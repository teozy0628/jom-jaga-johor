import L from './leaflet-setup';
import { MarkerClusterGroup } from 'leaflet.markercluster';
import { HeatLayer } from 'leaflet.heat';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

L.MarkerClusterGroup = MarkerClusterGroup;
L.markerClusterGroup = (options) => new MarkerClusterGroup(options);
L.HeatLayer = HeatLayer;
L.heatLayer = (latlngs, options) => new HeatLayer(latlngs, options);

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.start();
