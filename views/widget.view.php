<?php declare(strict_types = 0);

/**
 * @var CView $this
 * @var array $data
 */

$widget_container = (new CDiv())->addClass('network-speed-widget');

try {
    if (empty($data['items_data'])) {
        $widget_container->addItem((new CDiv(_('No items selected')))->addClass('ns-no-data'));
    } else {
        $item_count = count($data['items_data']);
        $i = 0;
        
        foreach ($data['items_data'] as $item) {
            $i++;
            $item_div = (new CDiv())->addClass('network-speed-item');
            
            $last_val = (float) $item['last_val'];
            $max_val = (float) $item['max_val'];
            $percent = $max_val > 0 ? round(($last_val / $max_val) * 100) : 0;
            
            $crit_threshold = $max_val * 0.3;
            $warn_threshold = $max_val * 0.6;
            
            // Determine status and colors
            $status_class = 'status-ok';
            $badge_class = 'badge-ok';
            $status_text = 'OK';
            
            if ($last_val < $crit_threshold) {
                $status_class = 'status-crit';
                $badge_class = 'badge-crit';
                $status_text = 'CRITICAL';
            } elseif ($last_val < $warn_threshold) {
                $status_class = 'status-warn';
                $badge_class = 'badge-warn';
                $status_text = 'WARNING';
            }
            
            // Main row combining value and info
            $main_row = (new CDiv())->addClass('ns-main-row');
            
            // Value section (Left)
            $value_section = (new CDiv())->addClass('ns-value-section');
            $value_section->addItem((new CSpan($item['last_val'] . ' MB/s'))->addClass('ns-value ' . $status_class));
            
            $trend_arrow = '→';
            if ($item['trend'] === 'up') $trend_arrow = '↑';
            elseif ($item['trend'] === 'down') $trend_arrow = '↓';
            $value_section->addItem((new CSpan($trend_arrow))->addClass('ns-trend ' . $status_class));
            
            $ua_status_text = 'ОК';
            if ($status_text === 'CRITICAL') $ua_status_text = 'КРИТИЧНО';
            elseif ($status_text === 'WARNING') $ua_status_text = 'ПОПЕРЕДЖЕННЯ';
            $value_section->addItem((new CSpan($ua_status_text . ' — ' . $percent . '%'))->addClass('badge ' . $badge_class));

            $main_row->addItem($value_section);
            
            // Info section (Right)
            $info_section = (new CDiv())->addClass('ns-info-section');
            $info_section->addItem((new CSpan($item['name']))->addClass('ns-title'));
            $info_section->addItem((new CSpan(_('Макс') . ': ' . $item['max_val'] . ' MB/s'))->addClass('ns-scale'));
            
            $main_row->addItem($info_section);
            
            $item_div->addItem($main_row);
            
            // Graph area
            $graph_div = (new CDiv())->addClass('ns-graph');
            $points = $item['points'];
            
            $width = 1000;
            $height = 100;
            
            $svg = (new CTag('svg', true))
                ->setAttribute('viewBox', '0 0 ' . $width . ' ' . $height)
                ->setAttribute('preserveAspectRatio', 'none');
                


            // Background Zones
            // OK Zone (> 60%)
            $svg->addItem((new CTag('rect', true))
                ->setAttribute('x', '0')->setAttribute('y', '0')
                ->setAttribute('width', $width)->setAttribute('height', '40')
                ->setAttribute('fill', '#1d3a28')->setAttribute('opacity', '0.4')
            );
            // WARN Zone (30-60%)
            $svg->addItem((new CTag('rect', true))
                ->setAttribute('x', '0')->setAttribute('y', '40')
                ->setAttribute('width', $width)->setAttribute('height', '30')
                ->setAttribute('fill', '#3a2d10')->setAttribute('opacity', '0.4')
            );
            // CRIT Zone (< 30%)
            $svg->addItem((new CTag('rect', true))
                ->setAttribute('x', '0')->setAttribute('y', '70')
                ->setAttribute('width', $width)->setAttribute('height', '30')
                ->setAttribute('fill', '#3a1818')->setAttribute('opacity', '0.5')
            );
            
            // Threshold Lines
            $svg->addItem((new CTag('line', true))
                ->setAttribute('x1', '0')->setAttribute('y1', '40')
                ->setAttribute('x2', $width)->setAttribute('y2', '40')
                ->setAttribute('stroke', '#e6a817')->setAttribute('stroke-width', '1')
                ->setAttribute('stroke-dasharray', '5,5')->setAttribute('opacity', '0.7')
            );
            $svg->addItem((new CTag('line', true))
                ->setAttribute('x1', '0')->setAttribute('y1', '70')
                ->setAttribute('x2', $width)->setAttribute('y2', '70')
                ->setAttribute('stroke', '#e05252')->setAttribute('stroke-width', '1')
                ->setAttribute('stroke-dasharray', '5,5')->setAttribute('opacity', '0.7')
            );



            if (count($points) > 1) {
                $minY = (float)$item['min_val'];
                $maxY = $max_val > $minY ? $max_val : $minY + 1;
                
                $minX = $points[0]['clock'];
                $maxX = end($points)['clock'];
                if ($maxX == $minX) $maxX = $minX + 1;
                
                $svg_points = [];
                foreach ($points as $p) {
                    $x = (($p['clock'] - $minX) / ($maxX - $minX)) * $width;
                    $val = max($minY, min($maxY, (float)$p['value']));
                    $y = $height - (($val / $maxY) * $height);
                    $svg_points[] = "$x,$y";
                }
                
                $fill_points = $svg_points;
                $fill_points[] = "$width,$height";
                $fill_points[] = "0,$height";
                
                $points_str = implode(' ', $svg_points);
                $fill_str = implode(' ', $fill_points);
                
                $line_color = '#4caf7d';
                if ($last_val < $crit_threshold) $line_color = '#e05252';
                elseif ($last_val < $warn_threshold) $line_color = '#e6a817';

                $svg->addItem(
                    (new CTag('polygon', true))
                        ->setAttribute('points', $fill_str)
                        ->addClass('ns-graph-fill')
                        ->setAttribute('fill', $line_color)
                );
                $svg->addItem(
                    (new CTag('polyline', true))
                        ->setAttribute('points', $points_str)
                        ->addClass('ns-graph-line')
                        ->setAttribute('stroke', $line_color)
                );
            } else {
                $svg->addItem((new CTag('text', true))
                    ->setAttribute('x', $width/2)->setAttribute('y', $height/2)
                    ->setAttribute('text-anchor', 'middle')->setAttribute('fill', '#8a8f99')
                    ->addItem(_('Немає даних'))
                );
            }
            
            $graph_div->addItem($svg);
            $item_div->addItem($graph_div);
            
            $widget_container->addItem($item_div);
            
            if ($i < $item_count) {
                $widget_container->addItem((new CDiv())->addClass('ns-divider'));
            }
        }
        
        // Add Legend (Ukrainian)
        $legend = (new CDiv())->addClass('ns-legend');
        $legend->addItem((new CDiv())
            ->addClass('legend-item')
            ->addItem((new CDiv())->addClass('legend-dot')->addStyle('background:#1d3a28;border:1px solid #4caf7d'))
            ->addItem('OK зона (≥60%)')
        );
        $legend->addItem((new CDiv())
            ->addClass('legend-item')
            ->addItem((new CDiv())->addClass('legend-dot')->addStyle('background:#3a2d10;border:1px solid #e6a817'))
            ->addItem('Увага зона (30–60%)')
        );
        $legend->addItem((new CDiv())
            ->addClass('legend-item')
            ->addItem((new CDiv())->addClass('legend-dot')->addStyle('background:#3a1818;border:1px solid #e05252'))
            ->addItem('Критична зона (<30%)')
        );
        $widget_container->addItem($legend);
    }
} catch (\Throwable $e) {
    $widget_container->addItem((new CDiv($e->getMessage()))->addStyle('color: red; padding: 10px;'));
}

(new CWidgetView($data))
    ->addItem($widget_container)
    ->show();
