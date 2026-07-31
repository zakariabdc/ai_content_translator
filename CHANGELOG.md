# Changelog

All notable changes to this project are documented in this file. The format is
based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this
project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0-rc1] - 2026-07-30

First public release candidate.

### Added
- Translate content entities (recursing into referenced Paragraphs), taxonomy
  terms, and `{{ 'string'|t }}` interface strings via any OpenAI-compatible API.
- Human-translation protection: generated translations are fingerprinted, and a
  translation authored or edited by a person is never overwritten unless an
  explicit overwrite is chosen.
- Automatic target-language detection (every enabled language except the site
  default).
- Configurable prompt template with an `@language` token, and an optional
  per-language glossary of preferred terms.
- Optional, provider-agnostic model parameters (`reasoning_effort`, `verbosity`,
  `temperature`) sent only when set.
- Three UI entry points, all using the Batch API: a per-node "Translate with AI"
  box, a bulk "Run translations" admin page, and an "AI translation" column on
  each node's Translations tab.
- API token stored in State, with a `settings.php` override for production.
- Support for Drupal 11.1+ and Drupal 12 (hooks implemented as OOP class
  methods with autowired services).

[1.0.0-rc1]: https://github.com/zakariabdc/ai_content_translator/releases/tag/1.0.0-rc1
