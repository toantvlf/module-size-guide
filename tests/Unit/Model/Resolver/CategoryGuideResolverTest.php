<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Tests\Unit\Model\Resolver;

use PHPUnit\Framework\TestCase;
use TVTCommerce\SizeGuide\Model\Resolver\CategoryGuideResolver;

final class CategoryGuideResolverTest extends TestCase
{
    private CategoryGuideResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new CategoryGuideResolver();
    }

    public function testReturnsNullWhenProductHasNoCategories(): void
    {
        // Arrange
        $productCategoryIds = [];
        $guides = [5 => ['is_active' => true, 'category_ids' => [5]]];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertNull($result);
    }

    public function testReturnsNullWhenThereAreNoGuidesAtAll(): void
    {
        // Arrange
        $productCategoryIds = [10, 20];
        $guides = [];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertNull($result);
    }

    public function testReturnsNullWhenNoGuideIsAssignedToAnyOfTheProductsCategories(): void
    {
        // Arrange
        $productCategoryIds = [10, 20];
        $guides = [1 => ['is_active' => true, 'category_ids' => [30, 40]]];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertNull($result);
    }

    public function testReturnsTheGuideIdWhenOneCategoryMatches(): void
    {
        // Arrange
        $productCategoryIds = [10, 20];
        $guides = [7 => ['is_active' => true, 'category_ids' => [20, 99]]];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertSame(7, $result);
    }

    public function testReturnsNullWhenTheMatchingGuideIsInactive(): void
    {
        // Arrange
        $productCategoryIds = [20];
        $guides = [7 => ['is_active' => false, 'category_ids' => [20]]];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertNull($result);
    }

    public function testSkipsAnInactiveGuideAndFallsThroughToAnActiveOneAssignedToADifferentCategory(): void
    {
        // Arrange
        $productCategoryIds = [20, 30];
        $guides = [
            1 => ['is_active' => false, 'category_ids' => [20]],
            2 => ['is_active' => true, 'category_ids' => [30]],
        ];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertSame(2, $result);
    }

    public function testFirstMatchingActiveGuideWinsWhenMultipleGuidesMatch(): void
    {
        // Arrange — iteration order decides priority (see class docblock).
        $productCategoryIds = [20];
        $guides = [
            3 => ['is_active' => true, 'category_ids' => [20]],
            4 => ['is_active' => true, 'category_ids' => [20]],
        ];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertSame(3, $result);
    }

    public function testReturnsNullWhenAGuideHasNoAssignedCategoriesAtAll(): void
    {
        // Arrange
        $productCategoryIds = [20];
        $guides = [1 => ['is_active' => true, 'category_ids' => []]];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertNull($result);
    }

    public function testMissingCategoryIdsKeyIsTreatedAsNoAssignments(): void
    {
        // Arrange — defensive default via null-coalescing in resolve().
        $productCategoryIds = [20];
        $guides = [1 => ['is_active' => true]];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertNull($result);
    }

    public function testMissingIsActiveKeyIsTreatedAsInactive(): void
    {
        // Arrange — empty()-based check treats an absent key the same as false.
        $productCategoryIds = [20];
        $guides = [1 => ['category_ids' => [20]]];

        // Act
        $result = $this->resolver->resolve($productCategoryIds, $guides);

        // Assert
        self::assertNull($result);
    }
}
