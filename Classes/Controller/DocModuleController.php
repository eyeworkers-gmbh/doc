<?php
declare(strict_types=1);

namespace GeorgRinger\Doc\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Fluid\View\StandaloneView;

class DocModuleController
{
    public function __construct(
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly UriBuilder $uriBuilder,
    ) {}

    public function mainAction(ServerRequestInterface $request): ResponseInterface
    {
        $settings = $this->extensionConfiguration->get('doc');

        $docRootPath = $settings['documentationRootPath'] ?? '';
        if (!$docRootPath) {
            throw new \UnexpectedValueException('Documentation root path not set', 1609235458);
        }

        // Resolve EXT: paths and any other virtual path notation to absolute filesystem path
        $docRootAbsPath = GeneralUtility::getFileAbsFileName($docRootPath);
        if (!$docRootAbsPath) {
            throw new \UnexpectedValueException('Documentation root path could not be resolved: ' . $docRootPath, 1609235459);
        }

        $documentationName = $settings['documentationName'] ?? 'Documentation';
        $darkMode = (bool)($settings['darkMode'] ?? false);

        // Build the docsify basePath: serve endpoint URL + absolute path as query param (unencoded)
        // so docsify can append filenames: basePath + '/_sidebar.md' = ?path=/abs/path/_sidebar.md
        $servePath = (string)$this->uriBuilder->buildUriFromRoute('ajax_doc_serve');
        $docBasePath = $servePath . '?path=' . rtrim($docRootAbsPath, '/');

        $templatePathAndFilename = GeneralUtility::getFileAbsFileName('EXT:doc/Resources/Private/Templates/Module.html');
        $view = GeneralUtility::makeInstance(StandaloneView::class);
        $view->setTemplatePathAndFilename($templatePathAndFilename);
        $view->assignMultiple([
            'docRootPath' => $docBasePath,
            'documentationName' => $documentationName,
            'darkMode' => $darkMode,
        ]);

        return new HtmlResponse($view->render());
    }
}
