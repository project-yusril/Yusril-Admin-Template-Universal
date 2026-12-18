"""Local Chromium smoke test; run via the YATU testing wrapper and a test HTTP server."""

import os
import secrets
import subprocess
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = 'http://127.0.0.1:8014'
EVIDENCE = Path('docs/evidence/dashboard-flow')
RUN = secrets.token_hex(8)
PASSWORD = secrets.token_urlsafe(32)
MAIL = {role: f'{role}-{RUN}@example.test' for role in ('admin', 'viewer')}

BOOTSTRAP = r'''<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = $app->make('db')->connection();
$target = $db->selectOne('select current_database() as db, current_user as role, inet_server_port() as port');
if ($target->db !== 'yatu_test' || $target->role !== 'yatu_test_user' || (int) $target->port !== 55432 || ! $app->environment('testing')) { exit(1); }
$emails = [getenv('YATU_BROWSER_ADMIN'), getenv('YATU_BROWSER_VIEWER')];
'''


def fixture(source):
    proc = subprocess.run(['php'], input=BOOTSTRAP + source, text=True, capture_output=True, env={
        **os.environ, 'YATU_BROWSER_ADMIN': MAIL['admin'], 'YATU_BROWSER_VIEWER': MAIL['viewer'],
        'YATU_BROWSER_PASSWORD': PASSWORD,
    })
    if proc.returncode:
        raise RuntimeError('PostgreSQL test fixture command failed.')


def login(page, role):
    page.goto(BASE + '/login')
    page.get_by_label('Email').fill(MAIL[role])
    page.get_by_label('Password').fill(PASSWORD)
    page.get_by_role('button', name='Sign in', exact=True).click()


def assert_width(page):
    assert page.evaluate('document.documentElement.scrollWidth === document.documentElement.clientWidth')


def browser_flow():
    EVIDENCE.mkdir(parents=True, exist_ok=True)
    with sync_playwright() as pw:
        path = os.environ.get('YATU_CHROMIUM_EXECUTABLE')
        browser = pw.chromium.launch(executable_path=path, args=['--disable-background-networking'])
        errors = []

        def context(width, height):
            ctx = browser.new_context(viewport={'width': width, 'height': height}, service_workers='block')

            def local_only(route):
                if route.request.url.startswith(BASE + '/'):
                    route.continue_()
                else:
                    errors.append('request to another origin')
                    route.abort()

            ctx.route('**/*', local_only)
            page = ctx.new_page()
            page.on('pageerror', lambda exc: errors.append(str(exc)))
            page.on('console', lambda msg: errors.append(msg.text) if msg.type in ('error', 'warning') else None)
            page.on('response', lambda res: errors.append(f'HTTP {res.status} on {res.url}') if res.status >= 400 else None)
            return page

        desktop = context(1440, 900)
        login(desktop, 'admin')
        expect(desktop.get_by_role('heading', name='Dashboard Templates', exact=True)).to_be_visible()
        expect(desktop.get_by_role('heading', name='Template Details', exact=True)).to_be_visible()
        assert_width(desktop)
        desktop.screenshot(path=EVIDENCE / 'gallery-1440x900.png', full_page=True)
        desktop.get_by_role('link', name='Preview RAG / LLM Dashboard', exact=True).click()
        expect(desktop.get_by_text('browser-admin-fixture.txt', exact=False)).to_be_visible()
        expect(desktop.get_by_text('browser-viewer-fixture.txt', exact=False)).to_have_count(0)
        desktop.screenshot(path=EVIDENCE / 'preview-rag-1440x900.png', full_page=True)
        desktop.go_back()
        desktop.get_by_role('link', name='Use Template: RAG / LLM Dashboard', exact=True).click()
        expect(desktop.get_by_role('link', name='Cancel', exact=True)).to_be_focused()
        desktop.get_by_role('link', name='Cancel', exact=True).click()
        desktop.get_by_role('link', name='Use Template: RAG / LLM Dashboard', exact=True).click()
        desktop.get_by_role('button', name='Apply', exact=True).click()
        expect(desktop).to_have_url(BASE + '/dashboards/rag-llm')
        desktop.get_by_role('button', name='Sign out', exact=True).click()
        login(desktop, 'admin')
        expect(desktop).to_have_url(BASE + '/dashboards/rag-llm')

        mobile = context(390, 844)
        login(mobile, 'viewer')
        expect(mobile).to_have_url(BASE + '/dashboard/templates')
        expect(mobile.get_by_role('heading', name='Template Details', exact=True)).not_to_be_visible()
        mobile.get_by_role('link', name='RAG / LLM Dashboard', exact=True).click()
        expect(mobile.get_by_role('heading', name='Template Details', exact=True)).to_be_visible()
        assert_width(mobile)
        mobile.screenshot(path=EVIDENCE / 'gallery-detail-390x844.png', full_page=True)
        mobile.get_by_role('link', name='Back to templates', exact=True).click()
        expect(mobile.get_by_role('heading', name='Template Details', exact=True)).not_to_be_visible()
        mobile.get_by_role('link', name='Preview E-Commerce Dashboard', exact=True).click()
        expect(mobile.get_by_text('Rp90.000', exact=True).first).to_be_visible()
        assert_width(mobile)
        mobile.screenshot(path=EVIDENCE / 'preview-ecommerce-390x844.png', full_page=True)

        desktop.goto(BASE + '/dashboard/templates?selected=ecommerce&confirm=1')
        desktop.get_by_role('button', name='Apply', exact=True).click()
        expect(desktop).to_have_url(BASE + '/dashboards/ecommerce')
        desktop.goto(BASE + '/dashboards/rag-llm?preview=1')
        expect(desktop.get_by_text('browser-admin-fixture.txt', exact=False)).to_be_visible()
        assert not errors, errors
        print(f'PASS Chromium {browser.version}: two accounts, two previews, cancel, apply, relogin, switch, mobile detail; no browser errors')
        browser.close()


if __name__ == '__main__':
    try:
        fixture(r'''
        (new Database\Seeders\YatuRolesSeeder)->run();
        config(['yatu.demo_seed_enabled' => true]);
        foreach (['Admin', 'Viewer'] as $i => $role) {
            $user = App\Models\User::query()->create(['name' => 'Browser '.$role, 'email' => $emails[$i], 'password' => getenv('YATU_BROWSER_PASSWORD')]);
            $user->assignRole($role);
            if (Illuminate\Support\Facades\Artisan::call('yatu:demo:seed', ['--owner' => $user->id]) !== 0) { exit(1); }
            $db->table('demo_documents')->where('owner_id', $user->id)->update(['filename' => 'browser-'.strtolower($role).'-fixture.txt']);
        }
        ''')
        browser_flow()
    finally:
        fixture(r'''
        $db->transaction(function () use ($db, $emails) {
            $users = App\Models\User::query()->whereIn('email', $emails)->get();
            $db->table('sessions')->whereIn('user_id', $users->modelKeys())->delete();
            $db->table('audit_logs')->where('subject_type', 'user')->whereIn('actor_id', $users->modelKeys())->delete();
            $users->each(fn ($user) => $user->delete());
        });
        ''')
