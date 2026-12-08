#!/usr/bin/env node

import { readdir, readFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';

const directory = resolve(process.argv[2] ?? 'seo-data/reports');
const fail = (file, message) => {
    throw new Error(`${file}: ${message}`);
};
const isNumber = (value) => typeof value === 'number' && Number.isFinite(value);
const sum = (rows, key) => rows.reduce((total, row) => total + (isNumber(row[key]) ? row[key] : 0), 0);

try {
    const files = (await readdir(directory))
        .filter((file) => file.toLowerCase().endsWith('.json'))
        .sort();

    if (files.length === 0) {
        throw new Error(`Aucun rapport JSON trouvé dans ${directory}`);
    }

    const reports = [];

    for (const file of files) {
        let report;
        try {
            report = JSON.parse(await readFile(join(directory, file), 'utf8'));
        } catch (error) {
            fail(file, `JSON illisible (${error.message})`);
        }

        if (report.schema_version !== '1.0') fail(file, 'schema_version doit être "1.0"');
        if (!/^\d{4}-\d{2}-\d{2}$/.test(report.reporting_period?.start_date ?? '')) fail(file, 'reporting_period.start_date invalide');
        if (!/^\d{4}-\d{2}-\d{2}$/.test(report.reporting_period?.end_date ?? '')) fail(file, 'reporting_period.end_date invalide');
        if (!Array.isArray(report.sources)) fail(file, 'sources doit être un tableau');

        for (const [collection, required] of [
            ['search_console_rows', ['clicks', 'impressions', 'ctr', 'position']],
            ['bing_webmaster_rows', ['clicks', 'impressions', 'ctr', 'position']],
            ['analytics_rows', ['sessions', 'key_events', 'qualified_leads']],
            ['ai_citation_rows', ['citations']],
        ]) {
            if (!Array.isArray(report[collection])) fail(file, `${collection} doit être un tableau`);
            report[collection].forEach((row, index) => {
                for (const field of required) {
                    if (!isNumber(row[field]) || row[field] < 0) {
                        fail(file, `${collection}[${index}].${field} doit être un nombre positif ou nul`);
                    }
                }
            });
        }

        reports.push({ file, ...report });
    }

    reports.sort((a, b) => a.reporting_period.start_date.localeCompare(b.reporting_period.start_date));
    const lines = [
        '# Synthèse SEO mensuelle',
        '',
        '| Période | Clics GSC | Impressions GSC | Clics Bing | Impressions Bing | Citations IA | Sessions organiques | Événements clés | Leads qualifiés |',
        '|---|---:|---:|---:|---:|---:|---:|---:|---:|',
    ];

    for (const report of reports) {
        const gsc = report.search_console_rows;
        const bing = report.bing_webmaster_rows;
        const analytics = report.analytics_rows;
        const clicks = sum(gsc, 'clicks');
        const impressions = sum(gsc, 'impressions');
        const period = `${report.reporting_period.start_date} → ${report.reporting_period.end_date}`;

        lines.push(`| ${period} | ${clicks} | ${impressions} | ${sum(bing, 'clicks')} | ${sum(bing, 'impressions')} | ${sum(report.ai_citation_rows, 'citations')} | ${sum(analytics, 'sessions')} | ${sum(analytics, 'key_events')} | ${sum(analytics, 'qualified_leads')} |`);
    }

    lines.push('', `Rapports lus : ${reports.map((report) => report.file).join(', ')}`);
    lines.push('Les valeurs sont des sommes des lignes fournies. Segmenter marque, pays, appareil et pages avant de décider des optimisations.');
    process.stdout.write(`${lines.join('\n')}\n`);
} catch (error) {
    process.stderr.write(`${error.message}\n`);
    process.exitCode = 1;
}
