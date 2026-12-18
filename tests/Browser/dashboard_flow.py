"""Local Chromium smoke test; run via the YATU testing wrapper and a test HTTP server."""

import os
import re
import secrets
import subprocess
from argparse import ArgumentParser
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = 'http://127.0.0.1:8014'
EVIDENCE = Path('docs/evidence/preview-task-10')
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


def tab_to(page, target):
    for _ in range(24):
        page.keyboard.press('Tab')
        if target.evaluate('(element) => element === document.activeElement'):
            return
    raise AssertionError(f'Not reached via Tab: {target}')


def academic_flow(page):
    evidence = Path('docs/evidence/preview-task-11')
    evidence.mkdir(parents=True, exist_ok=True)
    login(page, 'admin')
    page.goto(BASE + '/dashboard/templates?category=education&view=list')
    page.get_by_role('link', name='Preview Academic Dashboard', exact=True).click()
    expect(page.get_by_role('heading', name='Academic Dashboard')).to_be_visible()
    expect(page.get_by_text('Active students', exact=True).locator('+ dd')).to_have_text('2')
    expect(page.get_by_text('Offered credits', exact=True).locator('+ dd')).to_have_text('5')
    expect(page.get_by_text('TI-A', exact=True)).to_be_visible()
    expect(page.get_by_text('SI-A', exact=True)).to_have_count(0)

    program = page.get_by_label('Study program', exact=True)
    tab_to(page, program)
    program.press('ArrowDown')
    expect(program).to_have_value('si')
    page.keyboard.press('Tab')
    expect(page.get_by_role('button', name='Filter schedule')).to_be_focused()
    page.keyboard.press('Enter')
    expect(page.get_by_text('SI-A', exact=True)).to_be_visible()
    expect(page.get_by_text('TI-A', exact=True)).to_have_count(0)
    semester = page.get_by_label('Semester', exact=True)
    semester.select_option('2027-Genap')
    page.get_by_role('button', name='Filter schedule').click()
    expect(page.get_by_text('No demo classes match these filters.')).to_be_visible()
    semester.select_option('2026-Ganjil')
    page.get_by_role('button', name='Filter schedule').click()

    check = page.get_by_role('button', name='Check conflicts')
    tab_to(page, check)
    assert check.bounding_box()['height'] >= 44
    page.keyboard.press('Enter')
    expect(page).to_have_url(re.compile(r'#schedule-check$'))
    expect(page.get_by_text('Room conflict', exact=False).first).to_be_visible()
    expect(page.get_by_text('Lecturer conflict', exact=False).first).to_be_visible()
    expect(page.get_by_text('TI-A', exact=True)).to_have_count(0)
    assert_width(page)
    page.screenshot(path=evidence / 'academic-conflicts-320x800.png')

    page.get_by_label('Start time').fill('10:00')
    page.get_by_label('End time').fill('11:00')
    check.click()
    expect(page.get_by_text('No conflicts found', exact=False).first).to_be_visible()
    assert_width(page)
    page.screenshot(path=evidence / 'academic-adjacent-320x800.png')

    page.get_by_label('End time').fill('10:00')
    check.click()
    expect(page.get_by_label('End time')).to_have_attribute('aria-invalid', 'true')
    expect(program).to_have_value('si')
    expect(page).to_have_url(re.compile(r'#schedule-check$'))

    page.get_by_role('link', name='Back to templates', exact=True).click()
    expect(page).to_have_url(re.compile(r'\?(?=.*category=education)(?=.*view=list)'))
    page.goto(BASE + '/dashboard')
    expect(page).to_have_url(BASE + '/dashboard/templates')


def custom_flow(page, second_tab, other):
    evidence = Path('docs/evidence/preview-task-12')
    evidence.mkdir(parents=True, exist_ok=True)
    login(page, 'admin')
    page.goto(BASE + '/dashboard/templates?q=custom&view=list')
    page.get_by_role('link', name='Preview Custom Dashboard', exact=True).click()
    expect(page.get_by_role('heading', name='Custom Dashboard')).to_be_visible()
    expect(page.get_by_text('Read-only preview', exact=False)).to_be_visible()
    expect(page.get_by_role('button', name='Save layout')).to_have_count(0)
    page.get_by_role('link', name='Open layout editor').click()
    second_tab.goto(page.url)
    save = page.get_by_role('button', name='Save layout', exact=True)

    def widths(target):
        return target.get_by_role('combobox', name='Widget width', exact=True)

    add = page.get_by_role('button', name='Add widget', exact=True)
    tab_to(page, add)
    page.keyboard.press('Enter')
    expect(widths(page)).to_have_count(4)
    page.get_by_role('button', name='Remove widget', exact=True).last.click()
    duplicate = page.get_by_role('button', name=re.compile(r'^Duplicate widget')).first
    tab_to(page, duplicate)
    page.keyboard.press('Enter')
    expect(page.get_by_role('button', name=re.compile(r'^Duplicate widget'))).to_have_count(4)
    page.get_by_role('button', name=re.compile(r'^Move widget down')).first.click()
    expect(page.get_by_text('Widget moved to position', exact=False)).to_have_text('Widget moved to position 2')
    widths(page).first.select_option('6')
    page.get_by_role('button', name=re.compile(r'^Remove widget')).last.click()
    expect(page.get_by_role('button', name=re.compile(r'^Duplicate widget'))).to_have_count(3)
    save.click()
    expect(page.get_by_text('Layout saved.', exact=True)).to_be_visible()
    expect(widths(page).first).to_have_value('6')
    assert_width(page)
    page.screenshot(path=evidence / 'custom-editor-320x800.png')

    second_tab.get_by_role('button', name=re.compile(r'^Duplicate widget')).first.click()
    with second_tab.expect_response(lambda response: response.url == BASE + '/dashboards/custom/layout' and response.status == 409):
        second_tab.get_by_role('button', name='Save layout', exact=True).click()
    expect(second_tab.get_by_role('link', name='Load latest layout')).to_be_visible()
    expect(second_tab.get_by_text('Draft layout JSON')).to_be_visible()
    expect(second_tab.get_by_role('button', name='Save layout')).to_have_count(0)
    assert_width(second_tab)
    second_tab.screenshot(path=evidence / 'custom-conflict-320x800.png')
    second_tab.get_by_role('link', name='Load latest layout').click()
    expect(widths(second_tab).first).to_have_value('6')

    import_field = page.get_by_label('Layout JSON', exact=True)
    import_field.fill('{invalid')
    page.get_by_role('button', name='Import layout', exact=True).click()
    expect(page.get_by_text('Enter valid layout JSON.')).to_be_visible()
    expect(import_field).to_have_value('{invalid')
    import_field.fill('{"schemaVersion":1,"widgets":[{"instance":"only-commerce","type":"commerce.revenue","w":12}]}')
    page.get_by_role('button', name='Import layout', exact=True).click()
    expect(page.get_by_text('Layout saved.', exact=True)).to_be_visible()
    expect(widths(page)).to_have_count(1)

    login(other, 'viewer')
    other.goto(BASE + '/dashboards/custom')
    expect(widths(other)).to_have_count(3)
    reset = page.get_by_role('button', name='Reset layout', exact=True)
    reset.click()
    page.get_by_role('button', name='Confirm reset', exact=True).click()
    expect(page.get_by_text('Layout saved.', exact=True)).to_be_visible()
    expect(widths(page)).to_have_count(3)
    page.get_by_role('link', name='Back to templates', exact=True).click()
    expect(page).to_have_url(re.compile(r'\?(?=.*q=custom)(?=.*view=list)'))
    page.goto(BASE + '/dashboard')
    expect(page).to_have_url(BASE + '/dashboard/templates')


def rag_sources_flow(page):
    evidence = Path('docs/evidence/preview-task-13')
    evidence.mkdir(parents=True, exist_ok=True)
    login(page, 'admin')
    page.goto(BASE + '/dashboard/templates?q=rag&view=list')
    page.get_by_role('link', name='Preview RAG / LLM Dashboard', exact=True).click()
    page.get_by_role('searchbox', name='Document name').fill('admin-fixture')
    page.get_by_role('button', name='Filter documents').click()
    expect(page.get_by_role('searchbox', name='Document name')).to_have_value('admin-fixture')

    jump = page.get_by_role('link', name='Jump to source search')
    tab_to(page, jump)
    page.keyboard.press('Enter')
    expect(page).to_have_url(re.compile(r'#source-search$'))
    search = page.get_by_role('searchbox', name='Source query')
    tab_to(page, search)
    assert search.bounding_box()['height'] >= 44
    search.fill('localized excerpt')
    page.keyboard.press('Tab')
    top_results = page.get_by_label('Top results')
    expect(top_results).to_be_focused()
    top_results.press('1')
    expect(top_results).to_have_value('1')
    page.keyboard.press('Tab')
    expect(page.get_by_role('button', name='Search sources')).to_be_focused()
    page.keyboard.press('Enter')
    citation = page.get_by_role('link', name=re.compile(r'Open source'))
    expect(citation).to_have_count(1)
    assert_width(page)
    page.screenshot(path=evidence / 'rag-search-320x800.png')

    tab_to(page, citation)
    assert citation.bounding_box()['height'] >= 44
    page.keyboard.press('Enter')
    expect(page.get_by_role('heading', name='Source excerpt')).to_be_visible()
    expect(page.locator('article blockquote')).to_contain_text('Localized excerpt with a long synthetic reference:')
    assert_width(page)
    page.screenshot(path=evidence / 'rag-source-320x800.png')
    page.get_by_role('link', name='Back to source results').click()
    expect(search).to_have_value('localized excerpt')
    expect(top_results).to_have_value('1')
    expect(page.get_by_role('searchbox', name='Document name')).to_have_value('admin-fixture')
    expect(page.get_by_text('Read-only preview', exact=False)).to_be_visible()

    search.fill('vieweronlymarker')
    search.press('Enter')
    expect(page.get_by_text('No matching sources.', exact=True)).to_be_visible()
    expect(citation).to_have_count(0)
    assert_width(page)
    page.get_by_role('link', name='Back to templates', exact=True).click()
    expect(page).to_have_url(re.compile(r'\?(?=.*q=rag)(?=.*view=list)'))
    page.goto(BASE + '/dashboard')
    expect(page).to_have_url(BASE + '/dashboard/templates')


def browser_flow(academic_only, custom_only, rag_sources_only, capture):
    with sync_playwright() as pw:
        path = os.environ.get('YATU_CHROMIUM_EXECUTABLE')
        browser = pw.chromium.launch(executable_path=path, args=['--disable-background-networking'])
        errors = []

        def observe(page):
            page.on('pageerror', lambda exc: errors.append(str(exc)))
            page.on('console', lambda msg: errors.append(msg.text) if msg.type in ('error', 'warning') and not (
                custom_only and 'status of 409' in msg.text and msg.location.get('url') == BASE + '/dashboards/custom/layout'
            ) else None)

            def check_response(res):
                expected_conflict = custom_only and res.status == 409 and res.url == BASE + '/dashboards/custom/layout'
                if res.status >= 400 and not expected_conflict:
                    errors.append(f'HTTP {res.status} on {res.url}')

            page.on('response', check_response)
            return page

        def context(width, height):
            ctx = browser.new_context(viewport={'width': width, 'height': height}, service_workers='block')

            def local_only(route):
                if route.request.url.startswith(BASE + '/'):
                    route.continue_()
                else:
                    errors.append('request to another origin')
                    route.abort()

            ctx.route('**/*', local_only)
            return observe(ctx.new_page())

        if custom_only:
            draft = context(320, 800)
            second = observe(draft.context.new_page())
            custom_flow(draft, second, context(390, 844))
            assert not errors, errors
            print(f'PASS Chromium {browser.version}: Custom keyboard editing, save, stale 409, account isolation, import and confirmed reset; no unexpected browser errors')
            browser.close()
            return

        if academic_only:
            academic_flow(context(320, 800))
            assert not errors, errors
            print(f'PASS Chromium {browser.version}: Academic filters, empty state, cross-program conflicts, adjacent schedule, keyboard, 320 px; no browser errors')
            browser.close()
            return

        if rag_sources_only:
            rag_sources_flow(context(320, 800))
            assert not errors, errors
            print(f'PASS Chromium {browser.version}: RAG source search, top-k, citation, keyboard, restored filters, and 320 px; no browser errors')
            browser.close()
            return

        if capture:
            EVIDENCE.mkdir(parents=True, exist_ok=True)

        def screenshot(page, name, full_page=True):
            if capture:
                page.screenshot(path=EVIDENCE / name, full_page=full_page)
        desktop = context(1440, 900)
        login(desktop, 'admin')
        expect(desktop.get_by_role('heading', name='Dashboard Templates', exact=True)).to_be_visible()
        expect(desktop.get_by_role('heading', name='Template Details', exact=True)).to_be_visible()
        assert_width(desktop)
        screenshot(desktop, 'gallery-1440x900.png')
        desktop.get_by_role('link', name='Preview RAG / LLM Dashboard', exact=True).click()
        expect(desktop.get_by_text('browser-admin-fixture.txt', exact=False)).to_be_visible()
        expect(desktop.get_by_text('browser-viewer-fixture.txt', exact=False)).to_have_count(0)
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
        mobile.get_by_role('link', name='Back to templates', exact=True).click()
        expect(mobile.get_by_role('heading', name='Template Details', exact=True)).not_to_be_visible()
        mobile.get_by_role('link', name='Preview E-Commerce Dashboard', exact=True).click()
        expect(mobile.get_by_text('Rp90.000', exact=True)).to_have_count(2)
        expect(mobile.get_by_text('Rp109.000', exact=True)).to_be_visible()
        expect(mobile.get_by_text('Returned units', exact=True).locator('+ dd')).to_have_text('1')
        assert_width(mobile)

        desktop.goto(BASE + '/dashboard/templates?selected=ecommerce&confirm=1')
        desktop.get_by_role('button', name='Apply', exact=True).click()
        expect(desktop).to_have_url(BASE + '/dashboards/ecommerce')
        narrow = context(320, 800)
        login(narrow, 'admin')
        expect(narrow).to_have_url(BASE + '/dashboards/ecommerce')
        first_order = narrow.locator('#orders summary')
        tab_to(narrow, first_order)
        assert first_order.bounding_box()['height'] >= 44
        narrow.keyboard.press('Enter')
        expect(narrow.get_by_text('Total due', exact=True)).to_be_visible()
        assert_width(narrow)
        screenshot(narrow, 'ecommerce-320x800.png')

        narrow.goto(BASE + '/dashboard/templates?q=rag&view=list')
        narrow.get_by_role('link', name='Preview RAG / LLM Dashboard', exact=True).click()
        tab_to(narrow, narrow.get_by_role('link', name='Jump to documents'))
        narrow.keyboard.press('Enter')
        expect(narrow).to_have_url(re.compile(r'#documents$'))
        search = narrow.get_by_role('searchbox', name='Document name')
        tab_to(narrow, search)
        assert search.bounding_box()['height'] >= 44
        search.fill('ADMIN-FIXTURE')
        narrow.keyboard.press('Tab')
        status = narrow.get_by_label('Document status')
        expect(status).to_be_focused()
        status.press('r')
        expect(status).to_have_value('ready')
        submit = narrow.get_by_role('button', name='Filter documents')
        narrow.keyboard.press('Tab')
        expect(submit).to_be_focused()
        narrow.keyboard.press('Enter')
        expect(narrow).to_have_url(re.compile(r'document_status=ready.*#documents$'))
        expect(narrow.get_by_text('Read-only preview', exact=False)).to_be_visible()
        expect(narrow.locator('#documents')).to_have_css('border-top-color', 'rgb(109, 40, 217)')
        summary = narrow.locator('#documents summary')
        expect(summary).to_have_text('browser-admin-fixture.txt · Ready')
        tab_to(narrow, summary)
        assert summary.bounding_box()['height'] >= 44
        narrow.keyboard.press('Enter')
        excerpt = narrow.locator('#documents blockquote').first
        expect(excerpt).to_be_visible()
        expect(excerpt).to_have_css('white-space', 'pre-wrap')
        assert_width(narrow)
        screenshot(narrow, 'rag-filter-320x800.png')

        search.fill('viewer-fixture')
        search.press('Enter')
        expect(narrow.get_by_text('No documents match these filters.')).to_be_visible()
        expect(narrow.get_by_text('browser-viewer-fixture.txt', exact=False)).to_have_count(0)
        assert_width(narrow)
        screenshot(narrow, 'rag-empty-320x800.png')
        narrow.get_by_role('link', name='Clear document filters').click()
        expect(narrow.get_by_text('browser-admin-fixture.txt', exact=False)).to_be_visible()
        narrow.get_by_role('link', name='Back to templates', exact=True).click()
        expect(narrow).to_have_url(re.compile(r'\?(?=.*q=rag)(?=.*view=list)'))

        desktop.goto(BASE + '/dashboard/templates')
        desktop.get_by_role('link', name='Preview Deep Learning Dashboard', exact=True).click()
        expect(desktop.get_by_text('bentuk-v1', exact=True)).to_be_visible()
        expect(desktop.get_by_role('heading', name='Train and validation loss')).to_be_visible()
        a_charts = desktop.locator('article[aria-labelledby="run-DL-A"] svg')
        a_chart = a_charts.first
        expect(a_chart.locator('circle.yatu-loss-train')).to_have_count(3)
        expect(a_chart.locator('circle.yatu-loss-validation')).to_have_count(2)
        expect(a_chart.locator('circle.yatu-loss-train').last).to_have_attribute('cy', '130')
        expect(a_charts.last.locator('circle.yatu-loss-rate')).to_have_count(3)
        assert_width(desktop)
        screenshot(desktop, 'learning-comparison-1440x900.png')
        a_chart.locator('a[href*="checkpoint_epoch=2"]').first.click()
        expect(desktop.get_by_role('heading', name='Checkpoint A-2')).to_be_visible()
        expect(desktop.locator('#checkpoint')).to_contain_text('Synthetic validation F1: 0.80')

        narrow.goto(BASE + '/dashboard/templates?q=deep&view=list')
        narrow.get_by_role('link', name='Preview Deep Learning Dashboard', exact=True).click()
        start_epoch = narrow.get_by_label('First epoch')
        tab_to(narrow, start_epoch)
        start_epoch.press('2')
        expect(start_epoch).to_have_value('2')
        narrow.keyboard.press('Tab')
        expect(narrow.get_by_label('Last epoch')).to_be_focused()
        narrow.keyboard.press('Tab')
        expect(narrow.get_by_role('button', name='Apply epoch range')).to_be_focused()
        narrow.keyboard.press('Enter')
        expect(narrow).to_have_url(re.compile(r'epoch_from=2.*#runs$'))
        a_table = narrow.get_by_role('table', name='Epoch measurements for DL-A')
        b_table = narrow.get_by_role('table', name='Epoch measurements for DL-B')
        expect(a_table.get_by_role('link', name=re.compile('A-1'))).to_have_count(0)
        expect(a_table.get_by_role('row').last).to_contain_text('0.00')
        expect(a_table.get_by_role('row').last).to_contain_text('Not recorded')
        expect(b_table.get_by_role('row').last.get_by_text('Not recorded')).to_have_count(3)
        checkpoint = narrow.get_by_role('link', name='Open checkpoint A-2 for DL-A, epoch 2')
        tab_to(narrow, checkpoint)
        narrow.keyboard.press('Enter')
        expect(narrow.get_by_role('heading', name='Checkpoint A-2')).to_be_visible()
        expect(narrow.locator('#checkpoint')).to_contain_text('bentuk-v1 · DL-A · Epoch 2')
        expect(narrow.locator('#checkpoint')).to_be_focused()
        assert_width(narrow)
        screenshot(narrow, 'learning-checkpoint-320x800.png', full_page=False)
        narrow.get_by_role('link', name='Back to templates', exact=True).click()
        expect(narrow).to_have_url(re.compile(r'\?(?=.*q=deep)(?=.*view=list)'))
        narrow.goto(BASE + '/dashboard')
        expect(narrow).to_have_url(BASE + '/dashboards/ecommerce')
        assert not errors, errors
        print(f'PASS Chromium {browser.version}: two accounts, three previews, keyboard, 320 px, chart and checkpoint, filtered return, saved start page; no browser errors')
        browser.close()


if __name__ == '__main__':
    parser = ArgumentParser()
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument('--academic', action='store_true', help='Run only the Academic Preview smoke test and capture evidence.')
    mode.add_argument('--custom', action='store_true', help='Run only the Custom Dashboard smoke test and capture evidence.')
    mode.add_argument('--rag-sources', action='store_true', help='Run only the RAG source search smoke test and capture evidence.')
    mode.add_argument('--capture-baseline', action='store_true', help='Refresh earlier Preview screenshots explicitly.')
    args = parser.parse_args()
    try:
        fixture(r'''
        (new Database\Seeders\YatuRolesSeeder)->run();
        config(['yatu.demo_seed_enabled' => true]);
        foreach (['Admin', 'Viewer'] as $i => $role) {
            $user = App\Models\User::query()->create(['name' => 'Browser '.$role, 'email' => $emails[$i], 'password' => getenv('YATU_BROWSER_PASSWORD')]);
            $user->assignRole($role);
            if (Illuminate\Support\Facades\Artisan::call('yatu:demo:seed', ['--owner' => $user->id]) !== 0) { exit(1); }
            $db->table('demo_documents')->where('owner_id', $user->id)->update(['filename' => 'browser-'.strtolower($role).'-fixture.txt']);
            if ($role === 'Admin') {
                $documentId = $db->table('demo_documents')->where('owner_id', $user->id)->soleValue('id');
                $db->table('demo_document_chunks')->where('document_id', $documentId)->where('ordinal', 1)->update([
                    'body' => "Localized excerpt with a long synthetic reference:\n".str_repeat('RAG-source-reference', 8),
                ]);
            } else {
                $documentId = $db->table('demo_documents')->where('owner_id', $user->id)->soleValue('id');
                $db->table('demo_document_chunks')->where('document_id', $documentId)->where('ordinal', 1)->update(['body' => 'vieweronlymarker']);
            }
        }
        ''')
        browser_flow(args.academic, args.custom, args.rag_sources, args.capture_baseline)
    finally:
        fixture(r'''
        $db->transaction(function () use ($db, $emails) {
            $users = App\Models\User::query()->whereIn('email', $emails)->get();
            $db->table('sessions')->whereIn('user_id', $users->modelKeys())->delete();
            $db->table('audit_logs')->where('subject_type', 'user')->whereIn('actor_id', $users->modelKeys())->delete();
            $users->each(fn ($user) => $user->delete());
        });
        ''')
