<?php

require __DIR__ . '/bootstrap.php';
require OPM_ROOT . '/src/Ticketing/EntityResolver.php';
require OPM_ROOT . '/src/Ticketing/TicketBuilder.php';

use GlpiPlugin\Nms\Ticketing\EntityResolver;
use GlpiPlugin\Nms\Ticketing\TicketBuilder;

$nets = [
    ['entities_id' => 3, 'address' => '10.20.0.0', 'netmask' => '255.255.0.0'],
    ['entities_id' => 7, 'address' => '10.20.14.0', 'netmask' => '255.255.255.0'],
    ['entities_id' => 9, 'address' => 'bogus', 'netmask' => '255.255.255.0'],
];
check('asset entity wins', EntityResolver::resolve(5, '10.20.14.139', $nets, true, 1) === 5);
check('most specific IP network wins', EntityResolver::resolve(null, '10.20.14.139', $nets, true, 1) === 7);
check('wider network when only it contains the IP', EntityResolver::resolve(null, '10.20.99.1', $nets, true, 1) === 3);
check('no asset, no network → default entity', EntityResolver::resolve(null, '192.168.1.1', $nets, true, 1) === 1);
check('network step can be switched off', EntityResolver::resolve(null, '10.20.14.139', $nets, false, 1) === 1);
check('bad IP → default', EntityResolver::resolve(null, 'not-an-ip', $nets, true, 1) === 1);

$alarm = [
    'alarm_key' => '10000003244', 'entity_key' => 'E', 'device_name' => '10.20.3.139.10000000001', 'display_name' => 'VM-SERVER-02',
    'ip_address' => '10.20.14.139', 'category' => 'Server', 'alarm_code' => 'THRESHOLD-DOWN_VMware-vmCPUUtilization',
    'event_type' => 'Threshold Down', 'severity' => 1, 'severity_label' => 'Critical',
    'message' => 'CPU <b>85</b> %', 'mod_time' => '2026-09-30 10:41:54',
];
$cfg = ['title_pattern' => '[OPM-{alarm_key}] {severity}: {message} - {device}', 'content_pattern' => "Device: {device}\n{message}", 'service_user' => 42];
$asset = ['itemtype' => 'Computer', 'items_id' => 1529];

$in = TicketBuilder::build($alarm, $asset, 7, [], 3, $cfg);
check('title from pattern', $in['name'] === '[OPM-10000003244] Critical: CPU <b>85</b> % - VM-SERVER-02');
check('content escaped and line breaks kept', $in['content'] === "Device: VM-SERVER-02<br />\nCPU &lt;b&gt;85&lt;/b&gt; %");
check('entity set', $in['entities_id'] === 7);
check('incident by default', $in['type'] === TicketBuilder::TYPE_INCIDENT);
check('urgency from severity when template has none', $in['urgency'] === 5);
check('service user is requester and recipient', $in['_users_id_requester'] === 42 && $in['users_id_recipient'] === 42);
check('asset linked', $in['items_id'] === ['Computer' => [1529]]);
check('template id passed for mandatory checks', $in['_tickettemplate'] === 3);

$pre = ['urgency' => 2, 'itilcategories_id' => 11, '_users_id_requester' => 99, 'name' => 'template title', 'type' => 2];
$in = TicketBuilder::build($alarm, ['itemtype' => '', 'items_id' => 0], 7, $pre, 3, $cfg);
check('template urgency kept', $in['urgency'] === 2);
check('template category kept', $in['itilcategories_id'] === 11);
check('template requester kept', $in['_users_id_requester'] === 99);
check('template type kept', $in['type'] === 2);
check('our title overrides template title', str_starts_with($in['name'], '[OPM-10000003244]'));
check('no asset → no items_id', !array_key_exists('items_id', $in));

$long = TicketBuilder::render(str_repeat('x', 300), [], false);
check('title capped at 250 chars', strlen($long) === 250);
check('device falls back to device_name', TicketBuilder::vars(['display_name' => ''] + $alarm)['{device}'] === '10.20.3.139.10000000001');

// Final review Important 5: the ticket carries the alarm id, so a retry can find it.
check('externalid identifies the alarm', TicketBuilder::build($alarm, $asset, 7, [], 3, ['connections_id' => 2] + $cfg)['externalid'] === 'nms:2:10000003244');
check('externalid helper', TicketBuilder::externalId(2, '42') === 'nms:2:42');
check('same alarm id on two connections: two externalids', TicketBuilder::externalId(1, '42') !== TicketBuilder::externalId(2, '42'));
// Final review Important 6: GLPI only checks mandatory fields present in the input.
$in = TicketBuilder::build($alarm, $asset, 7, ['itilcategories_id' => 11], 3, $cfg);
check('missing mandatory fields reported', TicketBuilder::missingMandatory($in, ['itilcategories_id' => 7, 'locations_id' => 83, '_groups_id_assign' => 8, 'name' => 1]) === ['locations_id', '_groups_id_assign']);
check('no mandatory fields → nothing missing', TicketBuilder::missingMandatory($in, []) === []);

check('category variable available', TicketBuilder::vars($alarm)['{category}'] === 'Server');

done();
