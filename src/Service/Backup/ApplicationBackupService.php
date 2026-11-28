<?php

namespace App\Service\Backup;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ApplicationBackupService
{
    private const DB_FILENAME = 'database.sqlite';
    private const UPLOADS_DIRNAME = 'uploads';

    public function __construct(
        private readonly DatabaseBackupService $databaseService,
        private readonly UploadsBackupService $uploadsService,
        private readonly Filesystem $filesystem,
    ) {
    }

    /**
     * Genera un ZIP con:
     *   database.sqlite
     *   uploads/...
     *
     * El llamador es responsable de borrar el ZIP tras enviarlo.
     *
     * @throws DatabaseBackupException|\Doctrine\DBAL\Exception
     */
    public function exportToZip(): string
    {
        $stagingDir = $this->buildStagingDir();
        $this->filesystem->mkdir($stagingDir);

        try {
            // 1) Snapshot consistente de la DB
            $dbSnapshot = $this->databaseService->exportToTempFile();
            $this->filesystem->copy($dbSnapshot, $stagingDir.'/'.self::DB_FILENAME);
            $this->filesystem->remove($dbSnapshot);

            // 2) Copia de uploads
            $this->uploadsService->exportToDirectory($stagingDir.'/'.self::UPLOADS_DIRNAME);

            // 3) Empaquetar
            $zipPath = $stagingDir.'.zip';
            $this->createZip($stagingDir, $zipPath);

            return $zipPath;
        } finally {
            // El ZIP vive fuera del staging dir, así que sobrevive.
            $this->filesystem->remove($stagingDir);
        }
    }

    /**
     * Importa un ZIP generado por exportToZip().
     *
     * Flujo:
     *   1. Extraer en un directorio temporal.
     *   2. Validar presencia de database.sqlite y uploads/.
     *   3. Validar integridad y compatibilidad de esquema (salvo $force).
     *   4. Crear backup completo del estado actual (DB + uploads).
     *   5. Reemplazar DB y uploads.
     *   6. Ante fallo, restaurar ambos desde el backup completo.
     */
    public function importFromArchive(UploadedFile $zipFile, bool $force = false): void
    {
        if (!$zipFile->isValid()) {
            throw new ApplicationBackupException('El archivo ZIP no se subió correctamente.');
        }

        $extractDir = $this->buildStagingDir();
        $this->filesystem->mkdir($extractDir);

        try {
            $this->extractZip($zipFile->getRealPath(), $extractDir);

            $sourceDb = $extractDir.'/'.self::DB_FILENAME;
            $sourceUploads = $extractDir.'/'.self::UPLOADS_DIRNAME;

            if (!$this->filesystem->exists($sourceDb)) {
                throw new ApplicationBackupException(sprintf('El ZIP no contiene el archivo "%s".', self::DB_FILENAME));
            }
            if (!is_dir($sourceUploads)) {
                throw new ApplicationBackupException(sprintf('El ZIP no contiene la carpeta "%s".', self::UPLOADS_DIRNAME));
            }

            // Validaciones de la DB candidata (fallar rápido, sin tocar nada).
            $this->databaseService->assertFileIsValidSqlite($sourceDb);
            $this->databaseService->assertIntegrity($sourceDb);
            if (!$force) {
                $this->databaseService->assertCompatibleWith($sourceDb);
            }

            // Backup completo del estado actual.
            $fullBackupDir = $this->createFullBackup();

            try {
                // El esquema ya fue validado arriba → force = true.
                $this->databaseService->replaceWithFile($sourceDb, force: true);
                $this->uploadsService->replaceFromDirectory($sourceUploads);
            } catch (\Throwable $e) {
                try {
                    $this->databaseService->replaceWithFile(
                        $fullBackupDir.'/'.self::DB_FILENAME,
                        force: true,
                    );
                    $this->uploadsService->replaceFromDirectory(
                        $fullBackupDir.'/'.self::UPLOADS_DIRNAME,
                    );
                } catch (\Throwable $restoreError) {
                    throw new ApplicationBackupException('Error al importar y además falló la restauración. Import: '.$e->getMessage().' | Restore: '.$restoreError->getMessage(), previous: $e);
                }

                throw new ApplicationBackupException('Error al importar. Se restauró el estado anterior: '.$e->getMessage(), previous: $e);
            }
        } finally {
            $this->filesystem->remove($extractDir);
        }
    }

    /**
     * Backup completo del estado actual en "<ruta_db>.full-backup/".
     * Se sobreescribe en cada importación (representa el estado anterior).
     */
    private function createFullBackup(): string
    {
        $backupDir = $this->databaseService->getDatabasePath().'.full-backup';

        if ($this->filesystem->exists($backupDir)) {
            $this->filesystem->remove($backupDir);
        }
        $this->filesystem->mkdir($backupDir);

        $dbSnapshot = $this->databaseService->exportToTempFile();
        $this->filesystem->copy($dbSnapshot, $backupDir.'/'.self::DB_FILENAME);
        $this->filesystem->remove($dbSnapshot);

        $this->uploadsService->exportToDirectory($backupDir.'/'.self::UPLOADS_DIRNAME);

        return $backupDir;
    }

    private function buildStagingDir(): string
    {
        return sprintf(
            '%s%sdiru-backup-%s-%s',
            sys_get_temp_dir(),
            \DIRECTORY_SEPARATOR,
            date('Ymd-His'),
            bin2hex(random_bytes(4)),
        );
    }

    private function createZip(string $sourceDir, string $zipPath): void
    {
        $zip = new \ZipArchive();
        $result = $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if (true !== $result) {
            throw new ApplicationBackupException('No se pudo crear el archivo ZIP.');
        }

        $sourceDir = rtrim($sourceDir, \DIRECTORY_SEPARATOR);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            $filePath = $file->getPathname();
            $relative = str_replace(
                \DIRECTORY_SEPARATOR,
                '/',
                substr($filePath, \strlen($sourceDir) + 1),
            );

            if ($file->isDir()) {
                $zip->addEmptyDir($relative);
            } else {
                $zip->addFile($filePath, $relative);
            }
        }

        if (true !== $zip->close()) {
            throw new ApplicationBackupException('No se pudo finalizar el archivo ZIP.');
        }
    }

    private function extractZip(string $zipPath, string $targetDir): void
    {
        $zip = new \ZipArchive();
        if (true !== $zip->open($zipPath)) {
            throw new ApplicationBackupException('No se pudo abrir el archivo ZIP.');
        }

        try {
            // Protección contra "zip slip" / path traversal.
            for ($i = 0; $i < $zip->numFiles; ++$i) {
                $name = $zip->getNameIndex($i);
                if (false === $name) {
                    continue;
                }
                if (
                    str_contains($name, '..')
                    || str_starts_with($name, '/')
                    || str_starts_with($name, '\\')
                    || 1 === preg_match('/^[a-zA-Z]:[\\\\\/]/', $name)
                ) {
                    throw new ApplicationBackupException('El archivo ZIP contiene rutas no seguras.');
                }
            }

            if (true !== $zip->extractTo($targetDir)) {
                throw new ApplicationBackupException('No se pudo extraer el archivo ZIP.');
            }
        } finally {
            $zip->close();
        }
    }
}
