#!/usr/bin/env node
'use strict';

// Generates release notes from the commits since the previous release tag.
//
//   node .github/scripts/generate-release-notes.js <version>     print the notes
//   node .github/scripts/generate-release-notes.js --self-check  run the built-in checks
//
// Plain Node, no dependencies. Git runs through execFileSync, so no shell is
// involved. The repository comes from GITHUB_REPOSITORY.

const { execFileSync } = require('node:child_process');

const DEFAULT_REPOSITORY = 'trybunce/bunce-laravel';
const VERSION_PATTERN = /^[0-9]+\.[0-9]+\.[0-9]+$/;

// Order of the sections in the notes. Any other commit type falls into "other".
const SECTIONS = [
  ['feat', 'Features'],
  ['fix', 'Bug fixes'],
  ['docs', 'Documentation'],
  ['chore', 'Chores'],
  ['ci', 'CI'],
  ['test', 'Tests'],
  ['refactor', 'Refactoring'],
  ['other', 'Other changes'],
];

const KNOWN_TYPES = new Set(SECTIONS.map(([type]) => type).filter((type) => type !== 'other'));
const CONVENTIONAL_SUBJECT = /^([a-z]+)(?:\(([^)]*)\))?(!)?:\s*(.+)$/;

function parseSubject(subject) {
  const match = CONVENTIONAL_SUBJECT.exec(subject);

  if (match === null || !KNOWN_TYPES.has(match[1])) {
    return { type: 'other', scope: null, breaking: false, description: subject };
  }

  return {
    type: match[1],
    scope: match[2] || null,
    breaking: match[3] === '!',
    description: match[4],
  };
}

function linkPullRequests(text, repositoryUrl) {
  return text.replace(/\(#([0-9]+)\)/g, (_, number) => `([#${number}](${repositoryUrl}/pull/${number}))`);
}

function groupCommits(commits) {
  const groups = new Map(SECTIONS.map(([type]) => [type, []]));

  for (const commit of commits) {
    const parsed = parseSubject(commit.subject);
    groups.get(parsed.type).push({ ...parsed, sha: commit.sha });
  }

  return groups;
}

function renderEntry(entry, repositoryUrl) {
  const prefix = entry.type === 'other' || entry.scope === null ? '' : `**${entry.scope}:** `;
  const breaking = entry.breaking ? '**BREAKING** ' : '';
  // GitHub turns a short SHA into a commit link, so the entry stays short.
  const shortSha = entry.sha.slice(0, 7);

  return `- ${breaking}${prefix}${linkPullRequests(entry.description, repositoryUrl)} (${shortSha})`;
}

function renderNotes({ version, previousTag, commits, repositoryUrl }) {
  const lines = [`## v${version}`, ''];
  const groups = groupCommits(commits);
  let hasChanges = false;

  for (const [type, title] of SECTIONS) {
    const entries = groups.get(type);

    if (entries.length === 0) {
      continue;
    }

    hasChanges = true;
    lines.push(`### ${title}`, '');
    entries.forEach((entry) => lines.push(renderEntry(entry, repositoryUrl)));
    lines.push('');
  }

  if (!hasChanges) {
    lines.push('No changes since the previous release.', '');
  }

  if (previousTag !== null) {
    lines.push(`**Full changelog:** ${repositoryUrl}/compare/${previousTag}...v${version}`, '');
  }

  return lines.join('\n');
}

function git(args, cwd = process.cwd()) {
  return execFileSync('git', args, {
    cwd,
    encoding: 'utf8',
    maxBuffer: 64 * 1024 * 1024,
    stdio: ['ignore', 'pipe', 'pipe'],
  });
}

// The nearest release tag that is an ancestor of HEAD, or null for a first release.
function findPreviousTag(version, cwd = process.cwd()) {
  try {
    return git(['describe', '--tags', '--abbrev=0', '--match', 'v[0-9]*', '--exclude', `v${version}`], cwd).trim() || null;
  } catch (error) {
    // `git describe` exits with 128 when no tag matches. Anything else is a real failure.
    if (error.status === 128 && /No names found|No tags can describe/.test(String(error.stderr))) {
      return null;
    }

    throw error;
  }
}

function readCommits(previousTag, cwd = process.cwd()) {
  const range = previousTag === null ? ['HEAD'] : [`${previousTag}..HEAD`];
  const output = git(['log', '--no-merges', '--format=%H%x1f%s%x1e', ...range], cwd);

  return output
    .split('\x1e')
    .map((record) => record.trim())
    .filter((record) => record !== '')
    .map((record) => {
      const [sha, subject] = record.split('\x1f');

      return { sha, subject };
    });
}

function selfCheck() {
  const assert = require('node:assert/strict');
  const fs = require('node:fs');
  const os = require('node:os');
  const path = require('node:path');
  const repositoryUrl = 'https://github.com/example/repo';

  assert.deepEqual(parseSubject('feat(customers): add get() (#12)'), {
    type: 'feat',
    scope: 'customers',
    breaking: false,
    description: 'add get() (#12)',
  });
  assert.equal(parseSubject('fix!: drop the old option').breaking, true);
  assert.equal(parseSubject('ci: add release workflow').scope, null);
  assert.equal(parseSubject('refactor(client): split transport').type, 'refactor');
  assert.equal(parseSubject('Update the readme').type, 'other');
  assert.equal(parseSubject('wip: not a known type').type, 'other');
  assert.equal(parseSubject('feat add something').type, 'other');

  assert.equal(
    linkPullRequests('add thing (#7) and (#8)', repositoryUrl),
    `add thing ([#7](${repositoryUrl}/pull/7)) and ([#8](${repositoryUrl}/pull/8))`,
  );
  assert.equal(linkPullRequests('no pr here #9', repositoryUrl), 'no pr here #9');

  const commits = [
    { sha: 'aaaaaaa1111111', subject: 'feat(events): add trigger() (#3)' },
    { sha: 'bbbbbbb2222222', subject: 'fix(client): encode path segments' },
    { sha: 'ccccccc3333333', subject: 'docs: add changelog' },
    { sha: 'ddddddd4444444', subject: 'chore: bump pint' },
    { sha: 'eeeeeee5555555', subject: 'ci: add release workflow' },
    { sha: 'fffffff6666666', subject: 'test(events): cover trigger()' },
    { sha: '1111111aaaaaaa', subject: 'refactor!: tidy the client' },
    { sha: '2222222bbbbbbb', subject: 'Plain subject' },
  ];
  const groups = groupCommits(commits);

  assert.deepEqual([...groups.keys()], ['feat', 'fix', 'docs', 'chore', 'ci', 'test', 'refactor', 'other']);
  assert.equal(groups.get('other').length, 1);
  assert.equal(groups.get('feat')[0].scope, 'events');

  const notes = renderNotes({ version: '1.2.3', previousTag: 'v1.2.2', commits, repositoryUrl });
  const headings = notes.split('\n').filter((line) => line.startsWith('### '));

  assert.deepEqual(headings, [
    '### Features',
    '### Bug fixes',
    '### Documentation',
    '### Chores',
    '### CI',
    '### Tests',
    '### Refactoring',
    '### Other changes',
  ]);
  assert.ok(notes.startsWith('## v1.2.3\n'));
  assert.ok(notes.includes(`- **events:** add trigger() ([#3](${repositoryUrl}/pull/3)) (aaaaaaa)`));
  assert.ok(notes.includes('- **BREAKING** tidy the client (1111111)'));
  assert.ok(notes.includes('- Plain subject (2222222)'));
  assert.ok(notes.includes(`${repositoryUrl}/compare/v1.2.2...v1.2.3`));

  const empty = renderNotes({ version: '1.2.3', previousTag: null, commits: [], repositoryUrl });

  assert.ok(empty.includes('No changes since the previous release.'));
  assert.ok(!empty.includes('Full changelog'));

  // Git: a first release has no previous tag, and later ones find the nearest ancestor tag.
  const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'release-notes-'));

  try {
    const identity = ['-c', 'user.name=check', '-c', 'user.email=check@example.com'];
    const unsigned = ['-c', 'commit.gpgsign=false', '-c', 'tag.gpgsign=false'];
    const run = (...args) => git([...identity, ...unsigned, ...args], directory);

    run('init', '--quiet');
    run('commit', '--quiet', '--allow-empty', '-m', 'feat: first change');
    assert.equal(findPreviousTag('0.1.0', directory), null);
    assert.equal(readCommits(null, directory).length, 1);

    run('tag', '-a', 'v0.1.0', '-m', 'Release v0.1.0');
    run('commit', '--quiet', '--allow-empty', '-m', 'fix: second change');
    assert.equal(findPreviousTag('0.2.0', directory), 'v0.1.0');
    assert.deepEqual(
      readCommits('v0.1.0', directory).map((commit) => commit.subject),
      ['fix: second change'],
    );

    run('tag', '-a', 'v0.2.0', '-m', 'Release v0.2.0');
    assert.equal(findPreviousTag('0.2.0', directory), 'v0.1.0');
    assert.equal(findPreviousTag('0.3.0', directory), 'v0.2.0');
  } finally {
    fs.rmSync(directory, { recursive: true, force: true });
  }

  console.log('generate-release-notes self-check passed');
}

function main(argv) {
  if (argv[0] === '--self-check') {
    selfCheck();

    return;
  }

  const version = argv[0] ?? '';

  if (!VERSION_PATTERN.test(version)) {
    console.error('Usage: generate-release-notes.js <version>  (for example 1.2.3)');
    process.exit(1);
  }

  const repository = process.env.GITHUB_REPOSITORY || DEFAULT_REPOSITORY;
  const previousTag = findPreviousTag(version);
  const commits = readCommits(previousTag);

  process.stdout.write(
    renderNotes({ version, previousTag, commits, repositoryUrl: `https://github.com/${repository}` }),
  );
}

if (require.main === module) {
  main(process.argv.slice(2));
}

module.exports = {
  DEFAULT_REPOSITORY,
  VERSION_PATTERN,
  parseSubject,
  linkPullRequests,
  groupCommits,
  renderNotes,
  findPreviousTag,
  readCommits,
};
