<?php

namespace App\Repository;

use App\Entity\Product;
use App\Entity\ProductPhoto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

final class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /** @return list<Product> */
    public function findPublishedPage(
        ?string $categorySlug,
        ?string $search,
        ?bool $featured,
        string $sort,
        int $offset,
        int $limit,
    ): array {
        $queryBuilder = $this->createPublicQuery($categorySlug, $search, $featured);

        foreach ($this->sortExpressions($sort) as [$expression, $direction]) {
            $queryBuilder->addOrderBy($expression, $direction);
        }

        return $queryBuilder
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countPublished(
        ?string $categorySlug,
        ?string $search,
        ?bool $featured,
    ): int {
        $queryBuilder = $this->createPublicQuery($categorySlug, $search, $featured);
        $queryBuilder->select('COUNT(DISTINCT product.id)');

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function findPublishedBySlug(string $slug): ?Product
    {
        return $this->createQueryBuilder('product')
            ->innerJoin('product.category', 'category')
            ->addSelect('category')
            ->leftJoin('product.photos', 'photo')
            ->addSelect('photo')
            ->andWhere('product.slug = :slug')
            ->andWhere('product.isPublished = :published')
            ->andWhere('category.isPublished = :published')
            ->setParameter('slug', $slug)
            ->setParameter('published', true)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @param list<Product> $products
     *  @return array<int, ProductPhoto>
     */
    public function findPreferredPhotos(array $products): array
    {
        $ids = array_values(array_filter(array_map(
            static fn (Product $product): ?int => $product->getId(),
            $products,
        )));

        if ($ids === []) {
            return [];
        }

        $photos = $this->getEntityManager()->createQueryBuilder()
            ->select('photo', 'product')
            ->from(ProductPhoto::class, 'photo')
            ->innerJoin('photo.product', 'product')
            ->andWhere('product.id IN (:ids)')
            ->andWhere('product.isPublished = :published')
            ->setParameter('ids', $ids)
            ->setParameter('published', true)
            ->orderBy('photo.isPrimary', 'DESC')
            ->addOrderBy('photo.position', 'ASC')
            ->addOrderBy('photo.id', 'ASC')
            ->getQuery()
            ->getResult();

        $preferred = [];
        foreach ($photos as $photo) {
            $productId = $photo->getProduct()->getId();
            if ($productId !== null && !isset($preferred[$productId])) {
                $preferred[$productId] = $photo;
            }
        }

        return $preferred;
    }

    private function createPublicQuery(?string $categorySlug, ?string $search, ?bool $featured): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('product')
            ->innerJoin('product.category', 'category')
            ->addSelect('category')
            ->andWhere('product.isPublished = :published')
            ->andWhere('category.isPublished = :published')
            ->setParameter('published', true);

        if ($categorySlug !== null) {
            $queryBuilder
                ->andWhere('category.slug = :categorySlug')
                ->setParameter('categorySlug', $categorySlug);
        }

        if ($search !== null && $search !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search));
            $queryBuilder
                ->andWhere("(LOWER(product.name) LIKE :search ESCAPE '!' OR LOWER(product.shortDescription) LIKE :search ESCAPE '!' OR LOWER(product.description) LIKE :search ESCAPE '!')")
                ->setParameter('search', '%'.$escapedSearch.'%');
        }

        if ($featured !== null) {
            $queryBuilder
                ->andWhere('product.isFeatured = :featured')
                ->setParameter('featured', $featured);
        }

        return $queryBuilder;
    }

    /** @return list<array{string, string}> */
    private function sortExpressions(string $sort): array
    {
        return match ($sort) {
            'name_asc' => [['product.name', 'ASC'], ['product.id', 'ASC']],
            'name_desc' => [['product.name', 'DESC'], ['product.id', 'DESC']],
            'price_asc' => [
                ['CASE WHEN product.priceFrom IS NULL THEN 1 ELSE 0 END', 'ASC'],
                ['product.priceFrom', 'ASC'],
                ['product.name', 'ASC'],
            ],
            'price_desc' => [
                ['CASE WHEN product.priceFrom IS NULL THEN 1 ELSE 0 END', 'ASC'],
                ['product.priceFrom', 'DESC'],
                ['product.name', 'ASC'],
            ],
            'featured' => [['product.isFeatured', 'DESC'], ['product.sortOrder', 'ASC'], ['product.name', 'ASC']],
            default => [['product.sortOrder', 'ASC'], ['product.name', 'ASC'], ['product.id', 'ASC']],
        };
    }
}
