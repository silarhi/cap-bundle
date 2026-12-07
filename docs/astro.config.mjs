import { defineSilarhiDocs } from '@silarhi/docs-kit'

export default defineSilarhiDocs({
    slug: 'cap-bundle',
    title: 'Cap Bundle',
    description: 'Cap CAPTCHA (trycap.dev), the self-hosted proof-of-work reCAPTCHA alternative, in your Symfony forms.',
    sidebar: [
        { label: 'Getting started', items: [{ autogenerate: { directory: 'getting-started' } }] },
        { label: 'Guides', items: [{ autogenerate: { directory: 'guides' } }] },
        { label: 'Reference', items: [{ autogenerate: { directory: 'reference' } }] },
        { label: 'Upgrading', items: [{ autogenerate: { directory: 'upgrading' } }] },
    ],
})
