<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Model\Resolver;

/**
 * Pure, framework-free resolution logic: given the category IDs a product belongs to and a
 * map of every candidate size guide (its active flag + the category IDs it's assigned to),
 * decide which single guide (if any) applies to that product.
 *
 * Deliberately has zero Magento dependencies so it can be unit-tested in isolation (see
 * tests/Unit/Model/Resolver/CategoryGuideResolverTest.php) — mirrors
 * TVTCommerce_EmailOtpTwoFactorAuth's Model\Otp\OtpCodeVerifier in shape: all Magento-specific
 * wiring (loading the product's category IDs, loading active guides + their category
 * assignments from the DB) stays in Block/Product/SizeGuideLink.php, which calls this class
 * with plain arrays.
 */
class CategoryGuideResolver
{
    /**
     * @param int[] $productCategoryIds Category IDs the product belongs to.
     * @param array<int, array{is_active: bool, category_ids: int[]}> $guides Map of guide ID
     *        => guide data. Iteration order decides priority when a product matches more than
     *        one guide's categories — the first matching, active guide wins.
     * @return int|null The ID of the first active guide whose assigned categories intersect
     *                   the product's categories, or null if none apply.
     */
    public function resolve(array $productCategoryIds, array $guides): ?int
    {
        if ($productCategoryIds === []) {
            return null;
        }

        foreach ($guides as $guideId => $guide) {
            if (empty($guide['is_active'])) {
                continue;
            }

            $categoryIds = $guide['category_ids'] ?? [];
            if ($categoryIds !== [] && array_intersect($productCategoryIds, $categoryIds) !== []) {
                return (int) $guideId;
            }
        }

        return null;
    }
}
