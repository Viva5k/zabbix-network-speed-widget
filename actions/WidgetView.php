<?php declare(strict_types=0);

namespace Modules\NetworkSpeed\Actions;

use API;
use CControllerDashboardWidgetView;
use CControllerResponseData;

class WidgetView extends CControllerDashboardWidgetView
{

    protected function doAction(): void
    {
        try {
            $itemids = $this->fields_values['itemids'] ?? [];
            $min_val = $this->fields_values['min_val'] ?? '';
            $max_val = $this->fields_values['max_val'] ?? '';

            $min_val = $min_val !== '' ? (float) $min_val : 0.0;
            $max_val = $max_val !== '' ? (float) $max_val : 1000.0;

            $custom_names_json = $this->fields_values['custom_names_json'] ?? '{}';
            $custom_names_map = json_decode($custom_names_json, true) ?: [];

            $items_data = [];
            $item_index = 0;

            if ($itemids) {
                $items = API::Item()->get([
                    'output' => ['itemid', 'name', 'value_type', 'units'],
                    'itemids' => $itemids,
                    'preservekeys' => true
                ]);

                $time_period = $this->hasInput('time_period') ? $this->getInput('time_period') : [];
                $time_from = array_key_exists('from_ts', $time_period) ? (int) $time_period['from_ts'] : time() - 3600;
                $time_to = array_key_exists('to_ts', $time_period) ? (int) $time_period['to_ts'] : time();

                foreach ($itemids as $itemid) {
                    if (!isset($items[$itemid])) {
                        continue;
                    }
                    $item = $items[$itemid];

                    $display_name = (isset($custom_names_map[$itemid]) && $custom_names_map[$itemid] !== '')
                        ? $custom_names_map[$itemid]
                        : $item['name'];

                    $histories = API::History()->get([
                        'output' => ['clock', 'value'],
                        'history' => (int) $item['value_type'],
                        'itemids' => [$itemid],
                        'time_from' => $time_from,
                        'time_till' => $time_to,
                        'sortfield' => 'clock',
                        'sortorder' => 'DESC',
                        'limit' => 150
                    ]);

                    $histories = is_array($histories) ? array_reverse($histories) : [];

                    $last_val_mb = 0;
                    $points = [];
                    $trend = 'flat';

                    if (count($histories) > 0) {
                        $last_h = end($histories);
                        $last_val = (float) $last_h['value'];
                        $last_val_mb = round($last_val / 1048576, 2);

                        if (count($histories) > 1) {
                            $prev_val = (float) $histories[count($histories) - 2]['value'];
                            if ($last_val > $prev_val) {
                                $trend = 'up';
                            } elseif ($last_val < $prev_val) {
                                $trend = 'down';
                            }
                        }

                        foreach ($histories as $h) {
                            $points[] = [
                                'clock' => (int) $h['clock'],
                                'value' => round((float) $h['value'] / 1048576, 2)
                            ];
                        }
                    }

                    $items_data[] = [
                        'name' => $display_name,
                        'last_val' => $last_val_mb,
                        'points' => $points,
                        'min_val' => $min_val,
                        'max_val' => $max_val,
                        'trend' => $trend
                    ];
                }
            }

            $this->setResponse(new CControllerResponseData([
                'name' => $this->getInput('name', $this->widget !== null ? $this->widget->getDefaultName() : 'Network Speed'),
                'user' => [
                    'debug_mode' => $this->getDebugMode()
                ],
                'items_data' => $items_data
            ]));
        } catch (\Throwable $e) {
            $this->setResponse(
                (new CControllerResponseData([
                    'main_block' => json_encode([
                        'error' => [
                            'messages' => [
                                $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()
                            ]
                        ]
                    ], JSON_THROW_ON_ERROR)
                ]))->disableView()
            );
        }
    }
}
