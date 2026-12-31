import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { describe, expect, it } from 'vitest';
import { calculateDmccMilestones, buildDmccScheduleCsv } from '../src/lib/dmccSchedule';

const rootDir = path.resolve(import.meta.dirname, '..');
const distDir = path.join(rootDir, 'dist');
const hasDist = fs.existsSync(path.join(distDir, 'index.html'));

describe('UK DMCC SI 2026/1365 statutory schedule math', () => {
  it('computes initial cooling-off, pre-trial reminder, post-trial cooling-off, and 6-month notice for monthly trial plan', () => {
    const rows = calculateDmccMilestones('2027-01-01', 'monthly', 14);
    expect(rows.length).toBe(4);
    expect(rows[0].date).toBe('2027-01-15');
    expect(rows[1].date).toBe('2027-01-12');
    expect(rows[2].date).toBe('2027-01-29');
    expect(rows[3].date).toBe('2027-07-10');
  });

  it('computes annual pre-renewal reminder and 12-month cooling-off deadline without trial', () => {
    const rows = calculateDmccMilestones('2027-01-01', 'annual', 0);
    expect(rows.length).toBe(3);
    expect(rows[0].date).toBe('2027-01-15');
    expect(rows[1].date).toBe('2027-12-18');
    expect(rows[2].date).toBe('2028-01-15');
  });

  it('exports UTF-8 BOM CSV schedule cleanly', () => {
    const rows = calculateDmccMilestones('2027-01-01', 'quarterly', 7);
    const csv = buildDmccScheduleCsv(rows, 'Cotswold Roasters Ltd', 'quarterly');
    expect(csv.startsWith('\uFEFFTrader,Cycle,Milestone,TargetDateUTC,Statute,Requirement')).toBe(true);
    expect(csv).toContain('Cotswold Roasters Ltd');
    expect(csv).toContain('DMCC s. 258');
  });
});

describe('WordPress.org GPL plugin ZIP & PHP security hygiene', () => {
  it('packages subclear-uk-dmcc-v1.0.0.zip with POSIX forward slashes and required WP.org files', () => {
    const zipPath = path.join(rootDir, 'public', 'downloads', 'subclear-uk-dmcc-v1.0.0.zip');
    expect(fs.existsSync(zipPath)).toBe(true);
    const out = execFileSync(
      'python',
      ['-c', `import zipfile,json; z=zipfile.ZipFile(r"${zipPath}"); print(json.dumps(z.namelist()))`],
      { encoding: 'utf8' }
    );
    const entries: string[] = JSON.parse(out);
    expect(entries).toContain('subclear-uk-dmcc/subclear-uk-dmcc.php');
    expect(entries).toContain('subclear-uk-dmcc/readme.txt');
    expect(entries).toContain('subclear-uk-dmcc/LICENSE');
    expect(entries).toContain('subclear-uk-dmcc/uninstall.php');
    expect(entries.every((e) => !e.includes('\\'))).toBe(true);

    const php = fs.readFileSync(path.join(rootDir, 'plugin', 'subclear-uk-dmcc', 'subclear-uk-dmcc.php'), 'utf8');
    expect(php).toContain("if ( ! defined( 'ABSPATH' ) )");
    expect(php).toContain('wp_verify_nonce');
    expect(php).toContain('custom_order_tables');
  });
});

describe.skipIf(!hasDist)('Built static dist/ invariants', () => {
  it('builds all pages with self-hosted fonts, exit modal, feedback, supporters wall, zero raw Creem hrefs, and downloadable plugin ZIP', () => {
    const html = fs.readFileSync(path.join(distDir, 'index.html'), 'utf8');
    expect(html).toContain('lang="en-GB"');
    expect(html).toContain('/downloads/subclear-uk-dmcc-v1.0.0.zip');
    expect(html).toContain('/logo.svg');
    expect(html).toContain('sc-exit-modal');
    expect(html).toContain('id="feedback"');
    expect(html).toContain('/supporters/');
    expect(fs.existsSync(path.join(distDir, 'downloads', 'subclear-uk-dmcc-v1.0.0.zip'))).toBe(true);
    expect(fs.existsSync(path.join(distDir, 'uk-dmcc-woocommerce-checklist', 'index.html'))).toBe(true);
    expect(fs.existsSync(path.join(distDir, 'supporters', 'index.html'))).toBe(true);

    for (const rel of ['index.html', 'privacy/index.html', 'terms/index.html', 'supporters/index.html', 'uk-dmcc-woocommerce-checklist/index.html']) {
      const page = fs.readFileSync(path.join(distDir, ...rel.split('/')), 'utf8');
      expect(page).not.toMatch(/<a\b[^>]*\bhref\s*=\s*["'][^"']*creem\.io/i);
      expect(page).not.toMatch(/fonts\.googleapis\.com/i);
      expect(page).not.toMatch(/fiverr\.com/i);
    }
  });
});
