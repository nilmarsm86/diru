<?php

namespace App\Service\Backup;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

final class UploadsBackupService
{
    public function __construct(
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    /**
     * Ruta absoluta de la carpeta pública de uploads.
     */
    public function getUploadsPath(): string
    {
        return $this->projectDir.'/public/uploads';
    }

    /**
     * Copia el contenido actual de uploads a $targetDir.
     * Si el directorio no existe todavía, crea uno vacío
     * para que el ZIP siempre contenga la carpeta.
     */
    public function exportToDirectory(string $targetDir): void
    {
        $source = $this->getUploadsPath();

        if ($this->filesystem->exists($source)) {
            $this->filesystem->mirror($source, $targetDir);
        } else {
            $this->filesystem->mkdir($targetDir);
        }
    }

    /**
     * Reemplaza el contenido de uploads con el de $sourceDir.
     * Elimina primero la carpeta destino para evitar restos huérfanos.
     */
    public function replaceFromDirectory(string $sourceDir): void
    {
        $target = $this->getUploadsPath();

        if ($this->filesystem->exists($target)) {
            $this->filesystem->remove($target);
        }

        $this->filesystem->mirror($sourceDir, $target);
    }
}
