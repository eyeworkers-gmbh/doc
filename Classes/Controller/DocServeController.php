<?php
declare(strict_types=1);

namespace GeorgRinger\Doc\Controller;

use GuzzleHttp\Psr7\MimeType;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

class DocServeController
{
    private string $docRoot = '';

    public function __construct(ExtensionConfiguration $extensionConfiguration)
    {
        try {
            $settings = $extensionConfiguration->get('doc');
            $path = $settings['documentationRootPath'] ?? '';
            if ($path) {
                // Resolve EXT: paths and normalise to absolute filesystem path
                $resolved = GeneralUtility::getFileAbsFileName($path);
                $this->docRoot = $resolved ? PathUtility::getCanonicalPath($resolved) : '';
            }
        } catch (\Exception $e) {
            // do nothing
        }
    }

    public function mainAction(ServerRequestInterface $request): ResponseInterface
    {
        $file = $this->getFile($request->getQueryParams()['path'] ?? '');
        if (!$file) {
            return new Response('php://temp', 404);
        }

        $content = file_get_contents($file);
        $body = new Stream('php://temp', 'rw');
        $body->write($content);

        $response = (new Response())
            ->withBody($body)
            ->withAddedHeader('content-length', (string)filesize($file))
            ->withStatus(200);

        $mime = MimeType::fromFilename($file);
        if ($mime === null && str_ends_with(strtolower($file), '.md')) {
            $mime = 'text/markdown';
        }
        if ($mime) {
            $response = $response->withAddedHeader('content-type', $mime);
        }

        return $response;
    }

    private function getFile(string $path): string
    {
        if (!$this->docRoot || !$path) {
            return '';
        }

        // Normalise the incoming path
        $path = PathUtility::getCanonicalPath($path);

        // Security: path must be inside the configured doc root
        if (!str_starts_with($path, $this->docRoot . '/') && $path !== $this->docRoot) {
            return '';
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?? '');
        if (!in_array($ext, ['png', 'svg', 'gif', 'md', 'doc', 'docx', 'jpeg', 'jpg'], true)) {
            return '';
        }

        if (!is_file($path)) {
            return '';
        }

        return $path;
    }
}
