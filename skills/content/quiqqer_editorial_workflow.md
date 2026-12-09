---
name: quiqqer_editorial_workflow
description: Use when creating or editing content for QUIQQER pages, news articles, blog posts or bricks, including changes to how readers see or interact with individual images and other content elements.
category: content
---

# Edit pages and articles

Identify the page type, project language and part of the page the editor wants to change. Read existing content
before editing it. Look up the relevant instructions in the [public QUIQQER skill catalog](https://www.quiqqer.com/skills).
Check the installed packages, active template and available settings on the target site before applying them.
Its authenticated MCP can also provide project-specific skills or instructions matching the installed version.

If you are unsure which QUIQQER feature can deliver the requested result, describe it in the editor's terms
and search the [public MCP catalog](https://www.quiqqer.com/mcp) with `quiqqer_capability_search` and
`view: "available"`. Try an English term for the feature if needed. Before using a match, check that the
provider package and the feature are available on the target site.

- With `quiqqer/bricks`, pages, news articles and blog posts can embed a brick directly between paragraphs.
  Use `quiqqer_bricks_create_and_edit_blocks` to select or create the brick, then insert its reference at the
  intended position in the body. For example, `{{brick id=42}}` renders brick 42. Use the actual ID from the
  target site and preserve existing references when editing the surrounding text. For an image in a brick's
  configured field, inspect the brick type for a built-in setting.
- For markup in Template Presentation or a child template, use `quiqqer_template_presentation_css_classes`.
  For a landing page in that template, use `quiqqer_template_presentation_create_landingpage`.

## Images in the body

- **News and blog articles:** When adding or editing a photo, diagram or screenshot, enable click-to-enlarge
  if a larger version reveals useful detail. This also applies inside article-body bricks. For example, a
  1,800 px screenshot displayed at 650 px is a good candidate. Leave logos, icons, decorative images and
  images already shown at full size alone by default.
- **Other pages and bricks:** Enable enlargement when the editor asks for it. Respect explicit choices.
  Compare the intended display size with the source dimensions (available for QUIQQER images via
  `quiqqer_media_get` when recorded). If the benefit is unclear, ask once which images should open larger.
  If a click already leads somewhere else, clarify whether to replace that link before changing its behavior.
- When enlargement is appropriate, look up `media.image-zoom` in the public QUIQQER capability catalog
  (`quiqqer_capability_search`, `view: "available"`). Check the provider on the **target installation**,
  for example with `quiqqer_system_info_get`. If installed, apply the capability's instructions or the
  brick's matching image setting. If the provider is missing, name the package needed and leave the image
  unchanged. If installation status is unknown, clarify it before applying zoom.

Preserve the preview, alt text and caption. Read back the saved change. When a preview is available,
confirm that clicking the image opens the intended larger version.
