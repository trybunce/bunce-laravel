#!/usr/bin/env node
'use strict';

// Generates release notes from the commits since the previous release tag.
// Plain Node, no dependencies.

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

module.exports = {
  DEFAULT_REPOSITORY,
  VERSION_PATTERN,
  parseSubject,
  linkPullRequests,
  groupCommits,
  renderNotes,
};
