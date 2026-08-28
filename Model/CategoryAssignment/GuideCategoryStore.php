<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Model\CategoryAssignment;

use Magento\Framework\App\ResourceConnection;
use Psr\Log\LoggerInterface;

/**
 * Plain direct-DB store for tvt_sizeguide_category rows — a guide with NO rows here is never
 * shown on any product. Mirrors TVTCommerce_TopBar's Model\StoreTargeting\StoreTargetStore
 * pattern (no full AbstractModel/ResourceModel/Collection stack needed for a simple linking
 * table with no admin-grid need of its own — it's managed entirely through the parent guide's
 * edit form via a multiselect, see Block/Adminhtml/Guide/Edit/Form.php).
 */
class GuideCategoryStore
{
    private const LINK_TABLE = 'tvt_sizeguide_category';
    private const GUIDE_TABLE = 'tvt_sizeguide';

    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly LoggerInterface $logger
    ) {
    }

    /** @return int[] */
    public function fetchCategoryIds(int $guideId): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $select = $connection->select()
                ->from($this->resourceConnection->getTableName(self::LINK_TABLE), ['category_id'])
                ->where('guide_id = ?', $guideId);

            return array_map('intval', $connection->fetchCol($select));
        } catch (\Throwable $e) {
            $this->logger->error(
                'TVTCommerce_SizeGuide: failed to fetch guide category assignments',
                ['message' => $e->getMessage()]
            );

            return [];
        }
    }

    /** @param int[] $categoryIds */
    public function saveCategoryIds(int $guideId, array $categoryIds): void
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName(self::LINK_TABLE);

        $connection->delete($tableName, ['guide_id = ?' => $guideId]);

        foreach (array_unique(array_map('intval', $categoryIds)) as $categoryId) {
            if ($categoryId > 0) {
                $connection->insert($tableName, ['guide_id' => $guideId, 'category_id' => $categoryId]);
            }
        }
    }

    /**
     * @return array<int, array{is_active: bool, category_ids: int[]}> guide_id => guide data,
     *         for every guide that has at least one category assignment (active or not — the
     *         caller, Model\Resolver\CategoryGuideResolver via Block/Product/SizeGuideLink.php,
     *         is responsible for skipping inactive guides). A guide with zero assignments is
     *         absent from this map entirely, same "no rows = never shown" convention as above.
     */
    public function fetchGuideCategoryMap(): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $select = $connection->select()
                ->from(
                    ['g' => $this->resourceConnection->getTableName(self::GUIDE_TABLE)],
                    ['guide_id', 'is_active']
                )
                ->join(
                    ['l' => $this->resourceConnection->getTableName(self::LINK_TABLE)],
                    'l.guide_id = g.guide_id',
                    ['category_id']
                )
                // Without an explicit ORDER BY, MySQL gives no ordering guarantee for this join —
                // Model\Resolver\CategoryGuideResolver's docblock and README.md both document
                // "the first matching, active guide wins," which depends entirely on map
                // iteration order matching guide_id order. Pin that order here so the documented
                // behavior is actually guaranteed rather than an accident of current MySQL
                // version/table-maintenance state.
                ->order('g.guide_id ASC');
            $rows = $connection->fetchAll($select);

            $map = [];
            foreach ($rows as $row) {
                $guideId = (int) $row['guide_id'];
                if (!isset($map[$guideId])) {
                    $map[$guideId] = ['is_active' => (bool) $row['is_active'], 'category_ids' => []];
                }
                $map[$guideId]['category_ids'][] = (int) $row['category_id'];
            }

            return $map;
        } catch (\Throwable $e) {
            $this->logger->error(
                'TVTCommerce_SizeGuide: failed to fetch guide category map',
                ['message' => $e->getMessage()]
            );

            return [];
        }
    }
}
