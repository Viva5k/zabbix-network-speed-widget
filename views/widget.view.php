<?php declare(strict_types = 0);

/**
 * @var CView $this
 * @var array $data
 */

$widget_container = (new CDiv())->addClass('network-speed-widget');

if (empty($data['items_data'])) {
    $widget_container->addItem((new CDiv(_('No items selected')))->addClass('ns-no-data'));
} else {
    foreach ($data['items_data'] as $item) {
        $item_div = (new CDiv())->addClass('network-speed-item');
        
        $header = (new CDiv())
            ->addClass('ns-header')
            ->addItem((new CSpan($item['name']))->addClass('ns-title'))
            ->addItem((new CSpan('Max: ' . $item['max_val'] . ' MB/s'))->addClass('ns-scale'));
        $item_div->addItem($header);
        
        $value_container = (new CDiv())->addClass('ns-value-container');
        $value_container->addItem((new CSpan($item['last_val'] . ' MB/s'))->addClass('ns-value'));
        
        if ($item['trend'] === 'up') {
            $value_container->addItem((new CSpan('↑'))->addClass('ns-trend ns-up'));
        } elseif ($item['trend'] === 'down') {
            $value_container->addItem((new CSpan('↓'))->addClass('ns-trend ns-down'));
        } else {
            $value_container->addItem((new CSpan('→'))->addClass('ns-trend ns-flat'));
        }
        $item_div->addItem($value_container);
        
        $graph_div = (new CDiv())->addClass('ns-graph');
        $points = $item['points'];
        if (count($points) > 1) {
            $minY = $item['min_val'];
            $maxY = $item['max_val'];
            if ($maxY <= $minY) $maxY = $minY + 1;
            
            $width = 1000;
            $height = 100;
            
            $minX = $points[0]['clock'];
            $maxX = end($points)['clock'];
            if ($maxX == $minX) $maxX = $minX + 1;
            
            $svg_points = [];
            foreach ($points as $p) {
                $x = (($p['clock'] - $minX) / ($maxX - $minX)) * $width;
                $val = max($minY, min($maxY, $p['value']));
                $y = $height - ((($val - $minY) / ($maxY - $minY)) * $height);
                $svg_points[] = "$x,$y";
            }
            
            $fill_points = $svg_points;
            $fill_points[] = "$width,$height";
            $fill_points[] = "0,$height";
            
            $points_str = implode(' ', $svg_points);
            $fill_str = implode(' ', $fill_points);
            
            $svg = (new CTag('svg', true))
                ->setAttribute('viewBox', '0 0 1000 100')
                ->setAttribute('preserveAspectRatio', 'none');
                
            $svg->addItem(
                (new CTag('polygon', true))->setAttribute('points', $fill_str)->addClass('ns-graph-fill')
            );
            $svg->addItem(
                (new CTag('polyline', true))->setAttribute('points', $points_str)->addClass('ns-graph-line')
            );
            
            $graph_div->addItem($svg);
        } else {
            $graph_div->addItem((new CDiv(_('No data for period')))->addClass('ns-no-data-graph'));
        }
        
        $item_div->addItem($graph_div);
        $widget_container->addItem($item_div);
    }
}

(new CWidgetView($data))
    ->addItem($widget_container)
    ->show();
