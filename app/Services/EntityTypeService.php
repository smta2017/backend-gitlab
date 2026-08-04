<?php

namespace App\Services;

use App\Repositories\EntityTypeRepository;
use App\Entities\EntityType;
use App\Helpers\DataHelper;
use Illuminate\Support\Facades\App;

class EntityTypeService
{
    protected $entityTypeRepository;

    public function __construct(EntityTypeRepository $entityTypeRepository)
    {
        $this->entityTypeRepository = $entityTypeRepository;
    }

    public function all(array $params)
    {
        $perPage = $params['per_page'] ?? 10;
        $paginate = $params['paginate'] ?? true;

        if ($paginate === true || $paginate === "true") {
            return $this->entityTypeRepository->paginate($perPage);
        }

        return $this->entityTypeRepository->all();
    }

    public function create(array $attributes): EntityType
    {
        $entityType = new EntityType();
        $translatableKeys = DataHelper::getTranslatableFieldsVariations($entityType->translatedAttributes, config('translatable.locales'));
        $allowedAttr = array_merge($translatableKeys, $entityType->getFillable());
        $entityTypeArgs = DataHelper::filterArrayWithKeys($attributes, $allowedAttr);

        return $this->entityTypeRepository->create($entityTypeArgs);
    }

    public function update(array $attributes, int $id): EntityType
    {
        $entityType = new EntityType();
        $translatableKeys = DataHelper::getTranslatableFieldsVariations($entityType->translatedAttributes, config('translatable.locales'));
        $allowedAttr = array_merge($translatableKeys, $entityType->getFillable());
        $entityTypeArgs = DataHelper::filterArrayWithKeys($attributes, $allowedAttr);

        return $this->entityTypeRepository->update($entityTypeArgs, $id);
    }

    public function get(int $id): EntityType
    {
        return $this->entityTypeRepository->find($id);
    }

    public function delete(int $id): bool
    {
        return $this->entityTypeRepository->delete($id);
    }
}
