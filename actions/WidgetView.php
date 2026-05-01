<?php declare(strict_types = 0);

namespace Modules\NetworkSpeed\Actions;

use API;
use CControllerDashboardWidgetView;
use CControllerResponseData;

class WidgetView extends CControllerDashboardWidgetView {

    protected function doAction(): void {
        $itemids = $this->fields_values['itemids'] ?? [];
        $min_val = $this->fields_values['min_val'] ?? '';
        $max_val = $this->fields_values['max_val'] ?? '';

        $min_val = $min_val !== '' ? (float) $min_val : 0.0;
        $max_val = $max_val !== '' ? (float) $max_val : 1000.0; // Default 1000 MB/s

        $items_data = [];

        if ($itemids) {
            $items = API::Item()->get([
                'output' => ['itemid', 'name', 'value_type', 'units'],
                'itemids' => $itemids,
                'preservekeys' => true
            ]);

            $time_period = $this->getInput('time_period', []);
            $time_from = array_key_exists('from_ts', $time_period) ? $time_period['from_ts'] : time() - 3600;
            $time_to = array_key_exists('to_ts', $time_period) ? $time_period['to_ts'] : time();

            foreach ($itemids as $itemid) {
                if (!isset($items[$itemid])) continue;
                $item = $items[$itemid];
                
                $histories = API::History()->get([
                    'output' => ['clock', 'value'],
                    'history' => $item['value_type'],
                    'itemids' => $itemid,
                    'time_from' => $time_from,
                    'time_to' => $time_to,
                    'sortfield' => 'clock',
                    'sortorder' => 'DESC',
                    'limit' => 150
                ]);

                $histories = array_reverse($histories);

                $last_val_mb = 0;
                $points = [];
                $trend = 'flat';
                
                if (count($histories) > 0) {
                    $last_val = (float) end($histories)['value'];
                    $last_val_mb = round($last_val / 1048576, 2);
                    
                    if (count($histories) > 1) {
                        $prev_val = (float) $histories[count($histories)-2]['value'];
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
                    'name' => $item['name'],
                    'last_val' => $last_val_mb,
                    'points' => $points,
                    'min_val' => $min_val,
                    'max_val' => $max_val,
                    'trend' => $trend
                ];
            }
        }

        $this->setResponse(new CControllerResponseData([
            'name' => $this->getInput('name', $this->widget->getName()),
            'user' => [
                'debug_mode' => $this->getDebugMode()
            ],
            'items_data' => $items_data
        ]));
    }
}
