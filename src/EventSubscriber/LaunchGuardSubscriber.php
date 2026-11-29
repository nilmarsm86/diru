<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Solo la ventana de escritorio de Diru puede usar este servidor.
 *
 * El lanzador (Neutralino) genera un TICKET aleatorio en cada arranque de PHP y lo entrega en un
 * script generado (auto_prepend_file) que define DIRU_LAUNCH_TOKEN antes de cada petición. El
 * iframe entra por /__diru/auth?t=<ticket>; aquí se canjea por un SECRETO DE SESIÓN propio
 * (distinto del ticket, generado en el servidor) que viaja como cookie HttpOnly.
 *
 * Por qué dos valores en vez de uno: `php -S` escribe la línea de cada petición en stderr,
 * incluida GET /__diru/auth?t=<ticket>, y ese log puede acabar en diru.log o en un diálogo de
 * error. Si la cookie fuese igual al ticket (como en la versión anterior), ese único log
 * filtrado bastaría para suplantar la sesión mientras el proceso siga vivo. Con un secreto
 * generado aparte, el ticket solo sirve para canjear UNA VEZ ese secreto: el secreto en sí nunca
 * se escribe en ninguna URL ni, por tanto, en ningún log de `php -S` (solo viaja en la cabecera
 * Set-Cookie/Cookie, que `php -S` no registra).
 *
 * El canje es idempotente, no de un solo uso en sentido estricto: redimir el mismo ticket varias
 * veces devuelve siempre el MISMO secreto (no se genera uno nuevo cada vez). Se hizo así a
 * propósito: un "solo uso" que deniegue la segunda redención rompería la recuperación de sesión
 * tras F5 del lanzador (que vuelve a navegar a esta misma URL con el mismo ticket para recuperar
 * un PHP que ya estaba corriendo). La propiedad que de verdad importaba —que el valor expuesto en
 * los logs nunca sea el valor que autentica— se mantiene igual.
 *
 * Esto cierra el puerto local a: páginas web abiertas en el navegador normal del usuario
 * (CSRF y DNS rebinding contra 127.0.0.1), otros usuarios del equipo y cualquier otro
 * programa que escanee puertos. Requiere Symfony >= 6.1 (atributo #[Autowire]).
 *
 * Archivo: src/EventSubscriber/LaunchGuardSubscriber.php (se registra solo con autoconfigure).
 */
final class LaunchGuardSubscriber implements EventSubscriberInterface
{
    private const COOKIE = 'diru_launch';
    private const AUTH_PATH = '/__diru/auth';
    /** Subcarpeta de DIRU_DATA_DIR donde vive el secreto de sesión de cada ticket. */
    private const AUTH_SUBDIR = 'auth';
    /** Solo GET, y la ruta debe devolver un cuerpo mínimo (sin datos). Lo usa el lanzador.
     *  Nota: con router.php, /ping ya no llega hasta aquí (se resuelve antes); esta entrada
     *  queda como respaldo si algún día se sirve sin ese router. */
    private const PUBLIC_PATHS = ['/ping'];

    public function __construct(
        #[Autowire('%env(default::DIRU_LAUNCH_TOKEN)%')]
        private readonly ?string $token,
        #[Autowire('%env(default::DIRU_PARENT_ORIGIN)%')]
        private readonly ?string $parentOrigin,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
        #[Autowire('%env(default::DIRU_TYPE)%')]
        private readonly ?string $type,
        #[Autowire('%env(default::DIRU_DATA_DIR)%')]
        private readonly ?string $dataDir,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Antes del router (32) y del firewall de seguridad (8)
            KernelEvents::REQUEST => ['onRequest', 512],
            KernelEvents::RESPONSE => ['onResponse', -512],
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if ('web' === $this->type) {
            return;
        }

        if (null === $this->token || '' === $this->token) {
            // Sin lanzador (desarrollo en un navegador normal) solo se admite fuera de producción.
            // En producción falla cerrado: si el token no llegó, no se sirve nada.
            if ('prod' === $this->environment) {
                $event->setResponse($this->deny(Response::HTTP_SERVICE_UNAVAILABLE));
            }

            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();

        if ($request->isMethod('GET') && \in_array($path, self::PUBLIC_PATHS, true)) {
            return;
        }

        if (self::AUTH_PATH === $path) {
            $this->itIsAuthPath($request, $event);

            return;
        }

        $cookie = $request->cookies->get(self::COOKIE);
        if (!\is_string($cookie) || !$this->isValidSession($cookie)) {
            $event->setResponse($this->deny());
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if ('web' === $this->type) {
            return;
        }

        $headers = $event->getResponse()->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        if (!$headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'same-origin');
        }

        // Solo la ventana de escritorio puede incrustar la app (anti-clickjacking).
        // Si ya envías un Content-Security-Policy (p. ej. con Nelmio), añade ahí este mismo
        // frame-ancestors en vez de duplicar la cabecera.
        if (
            !$headers->has('Content-Security-Policy')
            && null !== $this->parentOrigin
            && 1 === preg_match('#^https?://[A-Za-z0-9.\-]+(:\d{1,5})?$#', $this->parentOrigin)
        ) {
            $headers->set('Content-Security-Policy', 'frame-ancestors '.$this->parentOrigin);
        }
    }

    private function deny(int $status = Response::HTTP_FORBIDDEN): Response
    {
        return new Response('Acceso denegado', $status, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function itIsAuthPath(Request $request, RequestEvent $event): void
    {
        $given = $request->query->all()['t'] ?? null;
        if (!$request->isMethod('GET') || !\is_string($given) || !hash_equals((string) $this->token, $given)) {
            $event->setResponse($this->deny());

            return;
        }

        if ('prod' === $this->environment && 'document' === $request->headers->get('sec-fetch-dest')) {
            $event->setResponse($this->deny());

            return;
        }

        $secret = $this->readOrCreateSecret();
        if (null === $secret) {
            // No se pudo leer ni crear el fichero de sesión (permisos, disco lleno...).
            $event->setResponse($this->deny(Response::HTTP_INTERNAL_SERVER_ERROR));

            return;
        }

        $response = new RedirectResponse('/');
        $response->headers->setCookie(
            Cookie::create(self::COOKIE, $secret, 0, '/', null, false, true, false, Cookie::SAMESITE_LAX),
        );
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $event->setResponse($response);
    }

    /** Ruta del fichero de sesión de ESTE ticket (uno por proceso PHP: el ticket es constante
     *  durante toda su vida). Debe coincidir con authFilePath() en php.js. */
    private function authFilePath(): ?string
    {
        if (null === $this->token || '' === $this->token || null === $this->dataDir || '' === $this->dataDir) {
            return null;
        }
        $dir = rtrim(str_replace('\\', '/', $this->dataDir), '/');

        return $dir.'/'.self::AUTH_SUBDIR.'/'.hash('sha256', $this->token).'.json';
    }

    /**
     * Devuelve el secreto de sesión de este ticket, creándolo la primera vez. Idempotente: si ya
     * existe, se devuelve el mismo (ver nota en la clase sobre por qué no se rota en cada canje).
     * flock evita que dos redenciones casi simultáneas (dos pestañas, una doble carga) generen
     * secretos distintos.
     */
    private function readOrCreateSecret(): ?string
    {
        $file = $this->authFilePath();
        if (null === $file) {
            return null;
        }

        $dir = \dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            error_log('Diru: no se pudo crear la carpeta de sesión '.$dir);

            return null;
        }

        $fh = @fopen($file, 'c+');
        if (false === $fh) {
            error_log('Diru: no se pudo abrir el fichero de sesión '.$file);

            return null;
        }

        try {
            if (!flock($fh, LOCK_EX)) {
                return null;
            }

            $raw = stream_get_contents($fh);
            $data = \is_string($raw) && '' !== $raw ? json_decode($raw, true) : null;
            if (\is_array($data) && isset($data['secret']) && \is_string($data['secret']) && '' !== $data['secret']) {
                return $data['secret'];
            }

            $secret = bin2hex(random_bytes(32));
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, (string) json_encode(['secret' => $secret, 'created' => time()]));
            fflush($fh);
            @chmod($file, 0600);

            return $secret;
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    private function isValidSession(string $cookie): bool
    {
        $file = $this->authFilePath();
        if (null === $file || !is_file($file)) {
            return false;
        }

        $raw = @file_get_contents($file);
        $data = \is_string($raw) ? json_decode($raw, true) : null;
        if (!\is_array($data) || !isset($data['secret']) || !\is_string($data['secret'])) {
            return false;
        }

        return hash_equals($data['secret'], $cookie);
    }
}
