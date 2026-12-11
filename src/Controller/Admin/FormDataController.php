<?php

declare(strict_types=1);

/*
 * This file is part of Alengo\Bundle\AlengoFormBundle.
 *
 * (c) alengo
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Alengo\Bundle\AlengoFormBundle\Controller\Admin;

use Alengo\Bundle\AlengoFormBundle\Api\FormData as FormDataApi;
use Alengo\Bundle\AlengoFormBundle\Entity\FormData;
use Alengo\Bundle\AlengoFormBundle\Export\CsvCellSanitizer;
use Alengo\Bundle\AlengoFormBundle\Repository\FormDataRepository;
use Alengo\Bundle\AlengoFormBundle\Service\SaveFormService;
use FOS\RestBundle\Context\Context;
use FOS\RestBundle\View\View;
use FOS\RestBundle\View\ViewHandlerInterface;
use Sulu\Component\Rest\AbstractRestController;
use Sulu\Component\Rest\Exception\EntityNotFoundException;
use Sulu\Component\Rest\ListBuilder\Doctrine\DoctrineListBuilderFactoryInterface;
use Sulu\Component\Rest\ListBuilder\Metadata\FieldDescriptorFactoryInterface;
use Sulu\Component\Rest\ListBuilder\PaginatedRepresentation;
use Sulu\Component\Rest\RestHelperInterface;
use Sulu\Component\Security\SecuredControllerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Admin API of the stored form submissions. As a {@see SecuredControllerInterface} every action is checked by Sulu's
 * security listener against the "sulu.form.datas" context: GET (list, CSV export, show) needs view, PUT edit and
 * DELETE delete — the same permissions FormDataAdmin uses to show the navigation item and toolbar actions.
 */
class FormDataController extends AbstractRestController implements SecuredControllerInterface
{
    protected static $entityName = FormData::class;

    public function __construct(
        ViewHandlerInterface $viewHandler,
        private readonly FieldDescriptorFactoryInterface $fieldDescriptorFactory,
        private readonly DoctrineListBuilderFactoryInterface $listBuilderFactory,
        private readonly RestHelperInterface $restHelper,
        private readonly FormDataRepository $repository,
        private readonly SaveFormService $formService,
    ) {
        parent::__construct($viewHandler);
    }

    public function cgetAction(Request $request): Response
    {
        $fieldDescriptors = $this->fieldDescriptorFactory->getFieldDescriptors('form_datas')
            ?? throw new \LogicException('The list "form_datas" (config/lists/form_datas.xml) is not loaded.');
        $listBuilder = $this->listBuilderFactory->create(FormData::class);
        $this->restHelper->initializeListBuilder($listBuilder, $fieldDescriptors);

        $limit = (int) $listBuilder->getLimit();

        $listData = $listBuilder->execute();

        foreach ($listData as &$row) {
            if (\is_array($row) && \array_key_exists('data', $row)) {
                $row['data'] = $this->formatDataColumn($row['data']);
            }
        }
        unset($row);

        if ('csv' === $request->getRequestFormat()) {
            $listData = \array_map(
                static fn (mixed $row): mixed => \is_array($row) ? CsvCellSanitizer::sanitizeRow($row) : $row,
                $listData,
            );
        }

        $listRepresentation = new PaginatedRepresentation(
            $listData,
            FormData::RESOURCE_KEY,
            (int) $listBuilder->getCurrentPage(),
            $limit,
            $listBuilder->count(),
        );

        return $this->handleView($this->view($listRepresentation));
    }

    public function getAction(int $id, Request $request): Response
    {
        $entity = $this->repository->find($id);
        if (null === $entity) {
            throw new NotFoundHttpException();
        }

        $apiEntity = $this->generateFormDataApiEntity($entity);
        $view = $this->generateViewContent($apiEntity);

        return $this->handleView($view);
    }

    public function putAction(int $id, Request $request): Response
    {
        $entity = $this->repository->find($id);
        if (null === $entity) {
            throw new NotFoundHttpException();
        }

        $updatedEntity = $this->formService->updateFormData($entity, $request->request->all());
        $apiEntity = $this->generateFormDataApiEntity($updatedEntity);
        $view = $this->generateViewContent($apiEntity);

        return $this->handleView($view);
    }

    public function deleteAction(int $id): Response
    {
        try {
            $this->repository->remove($id);
        } catch (\Exception) {
            throw new EntityNotFoundException(self::$entityName, $id);
        }

        return $this->handleView($this->view());
    }

    public function getSecurityContext(): string
    {
        return FormData::SECURITY_CONTEXT;
    }

    /**
     * Submissions are not localized: the permission applies to all of them, whatever the admin locale.
     */
    public function getLocale(Request $request): ?string
    {
        return null;
    }

    protected function generateFormDataApiEntity(FormData $entity): FormDataApi
    {
        return new FormDataApi($entity);
    }

    protected function generateViewContent(FormDataApi $entity): View
    {
        $view = $this->view($entity);
        $context = new Context();
        $context->setGroups(['fullFormData']);

        return $view->setContext($context);
    }

    private function formatDataColumn(mixed $data): ?string
    {
        if (null === $data) {
            return null;
        }

        if (!\is_array($data)) {
            return \is_scalar($data) ? (string) $data : null;
        }

        $parts = [];
        foreach ($data as $key => $value) {
            if (\is_array($value)) {
                $value = \json_encode($value);
            }
            $parts[] = $key . ': ' . (\is_scalar($value) ? (string) $value : '');
        }

        return \implode(' | ', $parts);
    }
}
