This is a **sample article** that shows everything the project pages can do. Replace the text and pictures with your own story — or copy this file, rename it and point a new project at it in `projects.js`.

## Overview

My portfolio is a fast, responsive website that brings my introduction, selected work, certificates and ICT reading together in one place. It is plain HTML, CSS and JavaScript, so it loads quickly and can be hosted anywhere that serves static files.

## What is on the site

- **Home** — who I am, a preview of my selected work, and the contact and appointment forms.
- **Selected Work** — project cards. Open a card to read the full write-up, just like this one.
- **Certificates** — every course I have completed, with a preview you can open and a PDF you can download.
- **Articles** — ICT reading on web development, networking, security, AI and more that visitors can browse, filter and search.

:::gallery
![Certificates page](assets/projects/portfolio-website/certificates.jpg "Certificates: previews, filters and PDF downloads")
![Articles page](assets/projects/portfolio-website/articles.jpg "Articles: topic filters and search")
:::

## How it is built

The site uses a small, deliberately simple toolbox:

1. **HTML** for the structure of every page.
2. **Bootstrap 5** and **Bootstrap Icons** for the layout helpers, pop-ups and icons.
3. **Custom CSS** in one `style.css` file, with a shared orange-and-ink colour palette.
4. **Vanilla JavaScript** for the mobile menu, filters, search and forms — no frameworks.

> Keep it simple: fewer moving parts means fewer things to break and a site that is easy to keep updating.

## Contact without a server

Because the site is static there is no back end to receive form submissions. Instead, the contact and appointment forms validate what a visitor types and then open **WhatsApp** with the message already filled in, ready to send.

## Made for small screens too

Every page adapts from desktop to phone: the navigation collapses into a menu button, card grids drop to a single column, and the text stays readable.

![The home page on a phone.](assets/projects/portfolio-website/mobile.jpg "The home page on a phone")

## Adding new projects

All projects live in one data file, so adding a new one is a few lines of text rather than a new page of code. Use this section to share what you learned, what went wrong, and what you would do differently next time.

---

*Want to see it for yourself? Use the button below.*
