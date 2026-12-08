<?php

require __DIR__ . '/bootstrap.php';

class CommonGLPI {}
class CommonDBTM extends CommonGLPI {}
class Html
{
    public static function submit($label, $options = []): string { return '<input type="submit" name="' . ($options['name'] ?? '') . '">'; }
    public static function hidden($name, $options = []): string { return '<input type="hidden" name="' . $name . '" value="' . ($options['value'] ?? '') . '">'; }
    public static function closeForm(): void { }
    public static function getPrefixedUrl($url): string { return $url; }
}
class Dropdown
{
    public static function showFromArray($name, $labels, $options = []): void { }
    public static function getDropdownName($table, $id): string { return $table === 'glpi_entities' ? 'Entity-' . $id : ''; }
}
class Entity
{
    public static function dropdown($options = []): void { }
}
class Group
{
    public static function dropdown($options = []): void { }
}
class User
{
    public static function dropdown($options = []): void { }
}
class TicketTemplate
{
    public static function dropdown($options = []): void { }
}
class ITILCategory
{
    public static function dropdown($options = []): void { }
}
class State
{
    public static function dropdown($options = []): void { }
}

/** Minimal GLPIKey stub. */
if (!class_exists('\GLPIKey', false)) {
    class GLPIKey
    {
        public function encrypt(string $value): string
        {
            return base64_encode('enc:' . $value);
        }
        public function decrypt($value)
        {
            if (!is_string($value)) {
                return false;
            }
            $dec = base64_decode($value, true);
            if ($dec === false || !str_starts_with($dec, 'enc:')) {
                return false;
            }
            return substr($dec, 4);
        }
    }
}

/** Session stub. */
if (!class_exists('\Session', false)) {
    class Session
    {
        public static $rights = [];
        public static function haveRight($name, $mask)
        {
            return ((int) (self::$rights[$name] ?? 0) & $mask) === $mask;
        }
        public static function getLoginUserID(): int { return 0; }
        public static function isCron(): bool { return false; }
    }
}

require OPM_ROOT . '/src/Connection/Connection.php';
require OPM_ROOT . '/src/Connection/ConnectionStore.php';
require OPM_ROOT . '/src/Connection/DbConnectionStore.php';
require OPM_ROOT . '/src/Connection/Settings.php';
require OPM_ROOT . '/src/RightDefinition.php';
require OPM_ROOT . '/src/Driver/Driver.php';
require OPM_ROOT . '/src/Driver/DriverFactory.php';
require OPM_ROOT . '/src/Driver/Capabilities.php';
require OPM_ROOT . '/src/Config.php';
require OPM_ROOT . '/src/Hygiene/Cidr.php';
require OPM_ROOT . '/src/Connection/ConnectionForm.php';

use GlpiPlugin\Nms\Connection\Connection;
use GlpiPlugin\Nms\Connection\DbConnectionStore;
use GlpiPlugin\Nms\Connection\ConnectionForm;
use GlpiPlugin\Nms\Driver\Driver;
use GlpiPlugin\Nms\Driver\DriverFactory;
use GlpiPlugin\Nms\Driver\Capabilities;
use GlpiPlugin\Nms\RightDefinition;
use GlpiPlugin\Nms\Connection\Settings;
use GlpiPlugin\Nms\Config;

/** Driver that reports capabilities per brand. */
final class FakeDriver implements Driver
{
    public function __construct(private Connection $conn) {}
    public function capabilities(): Capabilities
    {
        return new Capabilities(
            $this->conn->brand === 'opmanager',
            $this->conn->brand === 'opmanager',
            false,
            false,
            // PRTG: classic can acknowledge, v2 is read-only.
            $this->conn->brand === 'prtg' && Settings::fromJson($this->conn->settings)->get('prtg_api') === 'classic',
            false,
            $this->conn->brand === 'opmanager',
            false
        );
    }
    public function testConnection(): array { return ['ok' => true, 'message' => '']; }
    public function listDevices(): array { return []; }
    public function listActiveAlarms(): array { return []; }
    public function alarmByKey(string $key, string $entity_key = ''): ?array { return null; }
    public function addNote(string $alarm_key, string $text): void {}
    public function acknowledge(string $alarm_key): void {}
    public function clear(string $alarm_key): void {}
}

DriverFactory::setTestOverride(fn (Connection $c) => new FakeDriver($c));

$GLOBALS['DB'] = new class {
    /** @var array<string, list<array<string, mixed>>> */
    public array $tables = [];
    public int $insertId = 0;
    public function request(array $criteria): \ArrayIterator
    {
        $table = $criteria['FROM'] ?? '';
        $where = $criteria['WHERE'] ?? [];
        $out = [];
        foreach ($this->tables[$table] ?? [] as $row) {
            $ok = true;
            foreach ($where as $col => $val) {
                if (is_array($val)) {
                    foreach ($val as $op => $v) {
                        $rv = $row[$col] ?? null;
                        match ($op) {
                            '>'    => $ok = $ok && $rv > $v,
                            '<>'   => $ok = $ok && $rv !== $v,
                            'NOT'  => $ok = $ok && !in_array($rv, (array) $v, true),
                            default => $ok = $ok && $rv === $v,
                        };
                    }
                } elseif (!isset($row[$col]) || $row[$col] !== $val) {
                    $ok = false;
                }
            }
            if ($ok) {
                $out[] = $row;
            }
        }
        return new \ArrayIterator($out);
    }
    public function insert(string $table, array $fields): int
    {
        $this->insertId++;
        $row = $fields + ['id' => $this->insertId];
        $this->tables[$table][] = $row;
        return $this->insertId;
    }
    public function update(string $table, array $fields, array $where): void
    {
        if (!isset($this->tables[$table])) {
            return;
        }
        foreach ($this->tables[$table] as $i => $row) {
            $ok = true;
            foreach ($where as $col => $val) {
                if (!isset($row[$col]) || $row[$col] !== $val) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $this->tables[$table][$i] = array_merge($row, $fields);
            }
        }
    }
    public function delete(string $table, array $where): void
    {
        $this->tables[$table] = array_values(array_filter(
            $this->tables[$table] ?? [],
            fn (array $row) => !self::matches($row, $where)
        ));
    }
    public function tableExists(string $table): bool { return isset($this->tables[$table]); }
    public function fieldExists(string $table, string $field): bool { return false; }
    public function insertId(): int { return $this->insertId; }
    public function numrows(): int { return 0; }
    private static function matches(array $row, array $where): bool
    {
        foreach ($where as $col => $val) {
            if (!isset($row[$col]) || $row[$col] !== $val) {
                return false;
            }
        }
        return true;
    }
};

$enc = new \GLPIKey();
$connFields = [
    'name'             => 'opm.example.test',
    'brand'            => 'opmanager',
    'entities_id'      => 1,
    'is_recursive'     => 1,
    'url'              => 'https://opm.example.test',
    'api_key'          => $enc->encrypt('key-xyz'),
    'username'         => 'pg-nms',
    'password'         => $enc->encrypt('token-xyz'),
    'verify_tls'       => 1,
    'is_active'        => 1,
    'writeback_enabled' => 1,
    'tickets_enabled'  => 1,
    'webhook_token'    => $enc->encrypt('token-xyz'),
    'settings'         => '{}',
    'last_device_sync' => '',
    'last_alarm_sync'  => '',
    'last_status'      => '',
    'last_error'       => '',
    'date_creation'    => '2026-11-11 00:00:00',
    'date_mod'         => '2026-11-11 00:00:00',
];

$store = new DbConnectionStore();
$id1 = $store->save(array_merge($connFields, ['name' => 'opm.example.test']));
$id2 = $store->save(array_merge($connFields, [
    'name' => 'core-sw-01',
    'brand' => 'zabbix',
    'is_active' => 0,
]));
$id3 = $store->save(array_merge($connFields, [
    'name' => 'prtg.example.test',
    'brand' => 'prtg',
    'is_active' => 0,
]));

// --- Static render tests ---
$form = new ConnectionForm($store);
ConnectionForm::$lookups = static fn (int $cid): array => [
    'ranges'      => [7 => '10.20.0.0/16 (prod)'],
    'event_types' => ['deviceDown'],
    'outbox'      => ['pending' => 0, 'failed' => 0, 'last_error' => ''],
    'hygiene'     => [],
];

// No secret value appears in rendered HTML.
$html = $form->renderList();
check('list: the name links to the form, no Edit column', str_contains($html, 'connection.form.php?id=1">') && !str_contains($html, '>Edit</a>') && !str_contains($html, '<th></th>'));
check('list: entity shown by name, recursive marked', (bool) preg_match('#<td>Entity-\d+( \(and children\))?</td>#', $html), $html);
check('no secret in list HTML', strpos($html, 'key-xyz') === false && strpos($html, 'token-xyz') === false);

$html = $form->renderForm(1);
check('no secret in form HTML', strpos($html, 'key-xyz') === false && strpos($html, 'token-xyz') === false);
check('secret shown as set/not set', str_contains($html, 'Stored') || str_contains($html, 'Not set'), 'html=' . substr($html, 0, 500));

// Disabled switches appear for a fake driver whose capabilities are false.
// OpManager has all capabilities true, Zabbix has none (FakeDriver returns all false for zabbix).
$htmlZ = $form->renderForm(2);
check('webhook switch disabled for non-opmanager brand',
    str_contains($htmlZ, 'disabled'));

// --- POST without UPDATE right is refused ---
Session::$rights = ['plugin_nms_config' => READ];
$result = $form->handleSave(1, [
    'name' => 'hacked',
    'url' => 'https://evil.example.test',
]);
check('POST without UPDATE right refused', $result['ok'] === false);

// --- Saving with an empty secret field keeps the stored secret ---
Session::$rights = ['plugin_nms_config' => READ | UPDATE];
$result = $form->handleSave(1, [
    'name' => 'opm.example.test',
    'brand' => 'opmanager',
    'url' => 'https://opm.example.test',
    'api_key' => '', // empty = keep stored
    'webhook_token' => '', // empty = keep stored
    'is_active' => 1,
    'tickets_enabled' => 1,
    'writeback_enabled' => 1,
    'entities_id' => 1,
]);
check('save with empty secret keeps stored', $result['ok'] === true);
$c = $store->get(1);
check('api key unchanged', $c->secret('api_key') === 'key-xyz');
check('webhook token unchanged', $c->secret('webhook_token') === 'token-xyz');

// --- Brand select lists only brands that DriverFactory supports ---
$brands = ConnectionForm::supportedBrands();
check('supported brands excludes brands without driver', !in_array('librenms', $brands, true));
check('supported brands includes prtg', in_array('prtg', $brands, true));
check('supported brands includes zabbix', in_array('zabbix', $brands, true));
check('supported brands includes opmanager', in_array('opmanager', $brands, true));

// ---- Review R2: every per-connection setting is edited on the connection form ----
$html = $form->renderForm(1);
$names = [];
// The Zabbix block renders for a Zabbix connection only: take its fields from there.
check('opmanager form has no Zabbix block', !str_contains($html, 'zabbix_host_groups'));
check('opmanager form has no PRTG block', !str_contains($html, 'prtg_api'));
preg_match_all('/name="([^"]+)"/', $html . $form->renderForm(2) . $form->renderForm($id3), $m);
foreach ($m[1] as $n) {
    $names[rtrim($n, '[]')] = true;
}
// Rendered by GLPI dropdowns (stubbed here): checked through their call sites instead.
$dropdowns = ['match_mode', 'coverage_states', 'ticket_template', 'service_user', 'ticket_entity_default',
    'hygiene_glpi_groups', 'hygiene_glpi_users', 'hygiene_itil_category', 'hygiene_nms_group', 'hygiene_ticket_template'];
$src = (string) file_get_contents(OPM_ROOT . '/src/Connection/ConnectionForm.php');
// Run state written by the cron, not by a person.
$runState = ['last_hygiene_run', 'last_hygiene_ticket_run', 'last_hygiene_error'];
$missing = [];
foreach (array_keys(Settings::DEFAULTS) as $key) {
    if (in_array($key, $runState, true)) {
        continue;
    }
    $shown = in_array($key, $dropdowns, true)
        ? ((bool) preg_match("/'name'\s*=>\s*'" . preg_quote($key, '/') . "(\[\])?'/", $src) || str_contains($src, "showFromArray('{$key}'"))
        : isset($names[$key]);
    if (!$shown) {
        $missing[] = $key;
    }
}
check('connection form edits every Settings key', $missing === [], implode(', ', $missing));
check('form posts to its own controller with the id', str_contains($html, 'action="/plugins/nms/front/connection.form.php?id=1"'));
// WAF case 7 (1.2.1): one form per tab, each with its own Save; no form posts every tab.
check('no single form carries the old all-tabs marker', !str_contains($html, 'name="_nms_settings"'));
foreach (['connection', 'matching', 'tickets', 'filter', 'outbound', 'hygiene'] as $t) {
    check("tab {$t} has its own form and marker", (bool) preg_match('#<form[^>]*>(?:(?!</form>|<form).)*name="_nms_tab" value="' . $t . '"(?:(?!</form>|<form).)*name="update_connection"#s', $html . '</form>'), $t);
}
check('webhook token is generated, never typed in', !isset($names['webhook_token']) && isset($names['generate_webhook_token']));

// Saving validates with the 1.3.2 rules and stores per connection.
$post = [
    '_nms_settings' => 1, 'name' => 'opm.example.test', 'brand' => 'opmanager', 'url' => 'https://opm.example.test',
    'is_active' => 1, 'tickets_enabled' => 1, 'writeback_enabled' => 1, 'entities_id' => 1,
    'match_mode' => 'ip_only', 'ticket_source' => 'rules', 'ticket_severities' => ['1', '2'], 'service_user' => '12',
    'production_addressings' => ['7'], 'storm_threshold' => '5', 'storm_window_minutes' => '15', 'relink_window_hours' => '24',
    'outbound_max_attempts' => '10', 'ticket_title_pattern' => 'T {alarm_key}', 'ticket_content_pattern' => 'C {message}',
    'hygiene_frequency_days' => '7', 'hygiene_agent_stale_days' => '30', 'hygiene_mist_stale_days' => '30',
    'hygiene_probe_timeout_ms' => '1000', 'hygiene_unmanaged_availabilities' => 'Unmanaged',
];
$r = $form->handleSave(1, $post);
$s = Settings::fromJson($store->get(1)->settings);
check('settings saved on the connection', $r['ok'] && $r['errors'] === [] && $s->get('match_mode') === 'ip_only' && $s->get('service_user') === '12', implode(' | ', $r['errors']));
check('array fields stored as JSON, not "Array"', json_decode($s->get('ticket_severities'), true) === [1, 2] && json_decode($s->get('production_addressings'), true) === [7]);
check('settings of connection 2 untouched', Settings::fromJson($store->get(2)->settings)->get('match_mode') === Settings::DEFAULTS['match_mode']);

$r = $form->handleSave(1, ['match_mode' => 'magic'] + $post);
check('invalid setting reported', $r['errors'] !== []);

$r = $form->handleSave(1, ['url' => 'ftp://x'] + $post);
check('bad URL refused', $r['ok'] === false);

$r = $form->handleSave(1, ['name' => 'opm.example.test', 'brand' => 'opmanager']);
check('a POST without the marker leaves settings alone', Settings::fromJson($store->get(1)->settings)->get('service_user') === '12');
check('save keeps date_creation', $store->get(1)->date_creation === '2026-11-11 00:00:00');

$r = $form->handleSave(1, ['api_key_clear' => '1'] + $post);
check('stored API key can be removed', $store->get(1)->api_key === '');

// A new connection (id 0) is created inactive unless ticked.
$r = $form->handleSave(0, ['name' => 'vm-app-01 nms', 'brand' => 'opmanager', 'url' => 'https://opm.example.test']);
check('id 0 creates a connection', $r['ok'] && $r['id'] > 2 && $store->get($r['id'])->name === 'vm-app-01 nms' && $store->get($r['id'])->is_active === 0);
check('new connection form renders', str_contains($form->renderForm(0), 'name="update_connection"'));

// Inactive connections stay listed (the migrated one starts disabled).
check('list shows inactive connections', str_contains($form->renderList(), 'core-sw-01'));

// The webhook token is generated per connection and stored encrypted.
$token = $form->generateToken(2);
check('token generated for one connection', is_string($token) && strlen($token) >= 32 && $store->get(2)->secret('webhook_token') === $token && $store->get(2)->webhook_token !== $token);
check('other connection token unchanged', $store->get(1)->secret('webhook_token') === 'token-xyz');
check('generated token not rendered later', !str_contains($form->renderForm(2), $token));

// Formerly Config::sanitize() (global): now per connection.
$r = $form->handleSave(1, ['url' => 'https://opm.example.test:8061/', 'api_key' => '  abc123  '] + $post);
check('URL trailing slash trimmed', $store->get(1)->url === 'https://opm.example.test:8061');
check('new API key stored trimmed and encrypted', $store->get(1)->secret('api_key') === 'abc123' && $store->get(1)->api_key !== 'abc123');
$r = $form->handleSave(1, ['url' => ''] + $post);
check('blank URL keeps the stored URL (it is never rendered back)', $r['ok'] && $store->get(1)->url === 'https://opm.example.test:8061');
$r = $form->handleSave(1, ['url' => '', 'url_clear' => '1'] + $post);
check('stored URL can be removed', $r['ok'] && $store->get(1)->url === '');
$noTls = $post;
unset($noTls['verify_tls']);
$form->handleSave(1, $noTls);
check('unchecked TLS box stores 0', $store->get(1)->verify_tls === 0);

// ---- Zabbix connection: new-connection defaults and filter save ----
$r = $form->handleSave(0, ['_nms_settings' => 1, 'name' => 'zbx.example.test', 'brand' => 'zabbix', 'url' => 'https://192.0.2.50/zabbix', 'entities_id' => 3,
    'match_mode' => 'hybrid_name', 'ticket_source' => 'webhook', 'ticket_entity_default' => '0',
    'ticket_title_pattern' => Settings::DEFAULTS['ticket_title_pattern'], 'ticket_content_pattern' => Settings::DEFAULTS['ticket_content_pattern'],
    'ticket_severities' => ['1'], 'service_user' => '0', 'hygiene_frequency_days' => '7', 'hygiene_agent_stale_days' => '7', 'hygiene_mist_stale_days' => '7',
    'hygiene_probe_timeout_ms' => '1000', 'hygiene_unmanaged_availabilities' => "UnManaged\nDevice Not Monitored.", 'hygiene_probe_tcp_ports' => '22',
    'zabbix_host_groups' => " Linux \n\n Net ", 'zabbix_min_severity' => '4', 'zabbix_include_suppressed' => '1']);
$zs = Settings::fromJson($store->get($r['id'])->settings);
check('new zabbix connection gets Zabbix title pattern', $zs->get('ticket_title_pattern') === '[ZBX-{alarm_key}] {severity}: {message} - {device}');
check('new zabbix connection gets entity and unmanaged default', $zs->get('ticket_entity_default') === '3' && $zs->get('hygiene_unmanaged_availabilities') === '["Disabled"]');
check('zabbix filters saved validated', $zs->get('zabbix_host_groups') === "Linux\nNet" && $zs->get('zabbix_min_severity') === '4' && $zs->get('zabbix_include_suppressed') === '1');
$form->handleSave($r['id'], ['_nms_settings' => 1, 'brand' => 'zabbix', 'name' => 'zbx.example.test', 'match_mode' => 'hybrid_name', 'zabbix_min_severity' => '99', 'zabbix_host_groups' => "Linux
Net",
    'hygiene_frequency_days' => '7', 'hygiene_agent_stale_days' => '7', 'hygiene_mist_stale_days' => '7', 'hygiene_probe_timeout_ms' => '1000',
    'hygiene_unmanaged_availabilities' => 'Disabled', 'hygiene_probe_tcp_ports' => '22']);
$zs = Settings::fromJson($store->get($r['id'])->settings);
check('edit clamps severity, unticked suppressed is 0', $zs->get('zabbix_min_severity') === '5' && $zs->get('zabbix_include_suppressed') === '0');
$o2 = $form->handleSave(0, ['name' => 'o2', 'brand' => 'opmanager']);
check('new opmanager connection keeps DEFAULTS', Settings::fromJson($store->get($o2['id'])->settings)->toJson() === Settings::fromJson('{}')->toJson());
check('zabbix form shows saved groups', str_contains($form->renderForm($r['id']), "Linux\nNet</textarea>"));

// ---- PRTG connection: new-connection defaults, block save, v2 read-only ----
$prtgPost = ['_nms_settings' => 1, 'name' => 'prtg2.example.test', 'brand' => 'prtg', 'url' => 'https://192.0.2.60', 'entities_id' => 4,
    'match_mode' => 'hybrid_name', 'ticket_source' => 'webhook', 'ticket_entity_default' => '0',
    'ticket_title_pattern' => Settings::DEFAULTS['ticket_title_pattern'], 'ticket_content_pattern' => Settings::DEFAULTS['ticket_content_pattern'],
    'ticket_severities' => ['1'], 'service_user' => '0', 'hygiene_frequency_days' => '7', 'hygiene_agent_stale_days' => '7', 'hygiene_mist_stale_days' => '7',
    'hygiene_probe_timeout_ms' => '1000', 'hygiene_unmanaged_availabilities' => "UnManaged
Device Not Monitored.", 'hygiene_probe_tcp_ports' => '22',
    'writeback_enabled' => '1',
    'prtg_api' => 'classic', 'prtg_alarm_states' => 'down+warning+unusual', 'prtg_groups' => " Core 

 Branch "];
$r = $form->handleSave(0, $prtgPost);
$ps = Settings::fromJson($store->get($r['id'])->settings);
check('new prtg connection gets PRTG patterns, entity, unmanaged default', $ps->get('ticket_title_pattern') === '[PRTG-{alarm_key}] {severity}: {message} - {device}' && $ps->get('ticket_entity_default') === '4' && $ps->get('hygiene_unmanaged_availabilities') === '["Paused"]');
check('prtg settings saved validated', $ps->get('prtg_api') === 'classic' && $ps->get('prtg_alarm_states') === 'down+warning+unusual' && $ps->get('prtg_groups') === "Core
Branch");
check('classic keeps write-back', $store->get($r['id'])->writeback_enabled === 1);
$h = $form->renderForm($r['id']);
check('prtg form shows block and saved groups', str_contains($h, 'name="prtg_api"') && str_contains($h, "Core
Branch</textarea>") && str_contains($h, '<option value="v2">API v2 (experimental, read-only)'));
check('classic: write-back switch enabled', !preg_match('/name="writeback_enabled"[^>]*disabled/', $h));
$form->handleSave($r['id'], ['prtg_api' => 'v2'] + $prtgPost);
$h = $form->renderForm($r['id']);
check('v2 saved', Settings::fromJson($store->get($r['id'])->settings)->get('prtg_api') === 'v2');
check('v2: write-back cleared and switch disabled', $store->get($r['id'])->writeback_enabled === 0 && (bool) preg_match('/name="writeback_enabled"[^>]*disabled/', $h));
$form->handleSave($r['id'], ['name' => 'prtg2.example.test', 'brand' => 'prtg', '_nms_settings' => 1, 'match_mode' => 'hybrid_name'] + array_diff_key($prtgPost, ['prtg_api' => 1, 'prtg_groups' => 1, 'prtg_alarm_states' => 1]));
check('prtg keys untouched when the block is not posted', Settings::fromJson($store->get($r['id'])->settings)->get('prtg_api') === 'v2');
$o3 = $form->handleSave(0, ['_nms_settings' => 1, 'name' => 'o3', 'brand' => 'opmanager', 'prtg_api' => 'v2'] + $prtgPost);
check('prtg keys ignored for another brand', Settings::fromJson($store->get($o3['id'])->settings)->get('prtg_api') === 'classic');

// ---- WAF case 7 (1.2.1): each tab saves its own fields; nothing else is posted or changed ----
$wafSettings = Settings::fromJson('{}')->with([
    'match_mode' => 'ip_only', 'coverage_states' => '[3,7]',
    'ticket_source' => 'rules', 'ticket_severities' => '[1,2]', 'production_addressings' => '[7]', 'service_user' => '12',
    'ticket_use_ipnetwork_entity' => '1', 'ticket_title_pattern' => 'T {alarm_key}', 'ticket_content_pattern' => "C {message}\nD {device}",
    'ticket_filter_mode' => 'include', 'ticket_filter_event_types' => '["Device Down"]', 'ticket_filter_keywords' => "cpu\ndisk",
    'outbound_max_attempts' => '7',
    'hygiene_enabled' => '1', 'hygiene_glpi_users' => '[5]', 'hygiene_glpi_groups' => '[8,9]', 'hygiene_nms_group' => '4',
    'hygiene_probe_cidrs' => '["198.51.100.0/24","192.0.2.0/24"]', 'hygiene_probe_tcp_ports' => '[22,443]',
    'hygiene_unmanaged_availabilities' => '["UnManaged","Device Not Monitored."]',
])->toJson();
$wid = $store->save(array_merge($connFields, ['name' => 'waf.example.test', 'url' => 'https://nms.example.test', 'is_active' => 0, 'settings' => $wafSettings]));
$before = Settings::fromJson($store->get($wid)->settings);

// Stored values in the posted shape pass the validation unchanged (what the untouched tabs rely on).
$round = Config::sanitizeConnectionSettings(ConnectionForm::storedAsPost($before));
$diff  = [];
foreach (array_merge(...array_values(ConnectionForm::TAB_KEYS)) as $k) {
    if (($round['values'][$k] ?? null) !== $before->get($k)) {
        $diff[] = $k . '=' . ($round['values'][$k] ?? 'missing') . ' vs ' . $before->get($k);
    }
}
check('stored settings round-trip through the form validation', $round['errors'] === [] && $diff === [], implode(' | ', array_merge($round['errors'], $diff)));
$tabKeys = array_merge(...array_values(ConnectionForm::TAB_KEYS));
$allKeys = array_diff(array_keys(Settings::DEFAULTS), ['last_hygiene_run', 'last_hygiene_ticket_run', 'last_hygiene_error',
    'zabbix_host_groups', 'zabbix_min_severity', 'zabbix_include_suppressed', 'prtg_api', 'prtg_groups', 'prtg_alarm_states']);
check('every settings key belongs to exactly one tab', count($tabKeys) === count(array_unique($tabKeys)) && array_diff($allKeys, $tabKeys) === [] && array_diff($tabKeys, $allKeys) === [], implode(',', array_diff($allKeys, $tabKeys)));

// The production case: tick Active on the Connection tab, change nothing else.
$h = $form->renderForm($wid);
check('stored URL is not a field value (no URL posted back)', !preg_match('#value="https?://#', $h) && str_contains($h, 'https://nms.example.test'));
$r = $form->handleSave($wid, ['_nms_tab' => 'connection', 'name' => 'waf.example.test', 'brand' => 'opmanager', 'url' => '', 'api_key' => '', 'password' => '',
    'username' => 'pg-nms', 'entities_id' => 1, 'is_recursive' => 1, 'is_active' => 1, 'tickets_enabled' => 1, 'writeback_enabled' => 1, 'verify_tls' => 1]);
$c = $store->get($wid);
check('connection tab: Active saved, URL and secrets kept', $r['ok'] && $c->is_active === 1 && $c->url === 'https://nms.example.test' && $c->secret('api_key') === 'key-xyz' && $c->secret('password') === 'token-xyz');
check('connection tab: settings untouched', $c->settings === $store->get($wid)->settings && Settings::fromJson($c->settings)->toJson() === $before->toJson());

// A settings tab changes its own keys only, and never the connection row.
$r = $form->handleSave($wid, ['_nms_tab' => 'tickets', 'ticket_source' => 'webhook', 'ticket_severities' => ['1'], 'production_addressings' => ['7'],
    'service_user' => '12', 'ticket_title_pattern' => 'New {alarm_key}', 'ticket_content_pattern' => 'C2', 'relink_window_hours' => '24',
    'storm_threshold' => '10', 'storm_window_minutes' => '5', 'ticket_template' => '0', 'ticket_entity_default' => '0',
    // a field of another tab, posted by mistake, is ignored
    'match_mode' => 'name_only']);
$after = Settings::fromJson($store->get($wid)->settings);
$changed = [];
foreach (array_keys(Settings::DEFAULTS) as $k) {
    if ($after->get($k) !== $before->get($k)) {
        $changed[] = $k;
    }
}
sort($changed);
check('tickets tab: saved without errors', $r['ok'] && $r['errors'] === [], implode(' | ', $r['errors']));
check('tickets tab: only its own keys change', $changed === ['ticket_content_pattern', 'ticket_severities', 'ticket_source', 'ticket_title_pattern', 'ticket_use_ipnetwork_entity'], implode(',', $changed));
check('tickets tab: its unticked checkbox is saved off', $after->get('ticket_use_ipnetwork_entity') === '0');
check('tickets tab: other tabs keep their checkboxes and lists', $after->get('hygiene_enabled') === '1' && $after->get('hygiene_probe_cidrs') === '["198.51.100.0/24","192.0.2.0/24"]' && $after->get('match_mode') === 'ip_only');
$c = $store->get($wid);
check('tickets tab: connection row untouched', $c->is_active === 1 && $c->url === 'https://nms.example.test' && $c->tickets_enabled === 1 && $c->writeback_enabled === 1 && $c->verify_tls === 1 && $c->name === 'waf.example.test');

$r = $form->handleSave($wid, ['_nms_tab' => 'hygiene', 'hygiene_frequency_days' => '7', 'hygiene_agent_stale_days' => '7', 'hygiene_mist_stale_days' => '7',
    'hygiene_probe_timeout_ms' => '1000', 'hygiene_unmanaged_availabilities' => "UnManaged\nDevice Not Monitored.", 'hygiene_probe_cidrs' => '198.51.100.0/24',
    'hygiene_probe_tcp_ports' => '22,443', 'hygiene_glpi_users' => ['5'], 'hygiene_glpi_groups' => ['8', '9'], 'hygiene_nms_group' => '4']);
$after2 = Settings::fromJson($store->get($wid)->settings);
check('hygiene tab: unticked switch saved off, CIDRs saved', $r['ok'] && $after2->get('hygiene_enabled') === '0' && $after2->get('hygiene_probe_cidrs') === '["198.51.100.0/24"]', implode(' | ', $r['errors']));
check('hygiene tab: tickets and filter keys untouched', $after2->get('ticket_title_pattern') === 'New {alarm_key}' && $after2->get('ticket_filter_keywords') === "cpu\ndisk");

$r = $form->handleSave($wid, ['_nms_tab' => 'outbound', 'outbound_max_attempts' => '99']);
check('outbound tab: invalid value reported and stored value kept', $r['errors'] !== [] && Settings::fromJson($store->get($wid)->settings)->get('outbound_max_attempts') === '7');

$r = $form->handleSave($wid, ['_nms_tab' => 'webhook']);
check('unknown tab refused', $r['ok'] === false);
$r = $form->handleSave(0, ['_nms_tab' => 'tickets', 'ticket_source' => 'rules']);
check('settings tab of a new connection refused', $r['ok'] === false);
check('new connection: only the Connection tab is a form', substr_count($form->renderForm(0), 'name="_nms_tab"') === 1);

// The Test connection form posts the id only.
preg_match('#<form[^>]*>((?:(?!</form>|<form).)*name="test_connection"(?:(?!</form>|<form).)*)#s', $h . '</form>', $tm);
preg_match_all('/name="([^"]+)"/', $tm[1] ?? '', $tn);
check('test connection form posts the id only', ($tn[1] ?? []) === ['id', 'test_connection'], implode(',', $tn[1] ?? []));


// A connection saved without a name still has link text in the list (no Edit column since 1.2.2).
$idN = $store->save(array_merge($connFields, ['name' => '']));
check('list: unnamed connection still opens', str_contains($form->renderList(), 'connection.form.php?id=' . $idN . '">No name (' . $idN . ')</a>'));

done();
