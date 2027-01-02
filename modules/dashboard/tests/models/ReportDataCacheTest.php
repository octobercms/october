<?php

use Carbon\Carbon;
use Dashboard\Models\ReportDataCache;

/**
 * ReportDataCacheTest covers storing, reading and pruning the report data cache.
 */
class ReportDataCacheTest extends PluginTestCase
{
    /**
     * testPutRangeAndGetRangesRoundTrip ensures stored data points read back by date, leaving out today.
     */
    public function testPutRangeAndGetRangesRoundTrip()
    {
        $today = Carbon::now()->toDateString();

        (new ReportDataCache)->putRange('visits', [
            (object) ['oc_dimension' => '2026-01-01', 'total' => 1],
            (object) ['oc_dimension' => '2026-01-02', 'total' => 2],
            (object) ['oc_dimension' => $today, 'total' => 3],
        ]);

        $result = (new ReportDataCache)->getRanges('visits', Carbon::parse('2026-01-01'), Carbon::now());

        $this->assertEquals(['2026-01-01', '2026-01-02'], array_keys($result));
        $this->assertEquals(2, $result['2026-01-02']->total);
    }

    /**
     * testDeleteOldItemsRemovesOnlyRowsOlderThanThirtyDays ensures deleteOldItems keeps fresh cache entries.
     */
    public function testDeleteOldItemsRemovesOnlyRowsOlderThanThirtyDays()
    {
        $now = Carbon::now();

        ReportDataCache::insert([
            [
                'key' => 'prune-key',
                'value' => json_encode((object) ['oc_dimension' => '2026-01-01', 'total' => 1]),
                'value_date' => '2026-01-01',
                'created_at' => $now->copy()->subDays(31)->toDateTimeString(),
                'updated_at' => $now->copy()->subDays(31)->toDateTimeString(),
            ],
            [
                'key' => 'prune-key',
                'value' => json_encode((object) ['oc_dimension' => '2026-01-02', 'total' => 2]),
                'value_date' => '2026-01-02',
                'created_at' => $now->copy()->subDays(10)->toDateTimeString(),
                'updated_at' => $now->copy()->subDays(10)->toDateTimeString(),
            ],
        ]);

        ReportDataCache::deleteOldItems();

        $this->assertEquals(['2026-01-02'], ReportDataCache::where('key', 'prune-key')->pluck('value_date')->all());
    }
}
