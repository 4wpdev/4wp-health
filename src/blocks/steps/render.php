<?php
/**
 * Steps block render.
 *
 * @package ForWP\Health
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$metric     = 'steps';
$class_name = 'steps';

require __DIR__ . '/../_render-metric.php';
