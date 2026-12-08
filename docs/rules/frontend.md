# Frontend rules

The plugin ships control panel screens only. Site templates belong to the site.

## Control panel

- Use Craft's own form fields, element selects and CSS custom properties. Keep custom CSS to layout.
- There is no JavaScript build step. Scripts live in the Twig templates.
- Element selects fire events through Garnish, not the DOM. The reviews list watches them with a `MutationObserver`.
- Translate every string with the `product-review` category and add it to `src/translations/en/product-review.php`.

## Escaping

| Where | Use |
| --- | --- |
| HTML in Twig | `{{ review.renderComment() }}` |
| Plain text in Twig | `{{ review.comment }}`, which Twig escapes. Never add `\|raw` |
| `VueAdminTable` callbacks | `Craft.escapeHtml()` on **every** value, including titles, names and URLs |

`VueAdminTable` writes callback output through `innerHTML`, and truncating purified HTML can split a tag.
