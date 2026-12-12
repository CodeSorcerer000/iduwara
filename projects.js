/* =============================================================================
   projects.js  —  YOUR "SELECTED WORK" PROJECTS (this is the only file to edit)

   Every project listed here appears on the home page preview (first 3) and on
   work.html. Add an `article` and the card becomes a link to a full article
   page (project.html?p=<slug>) that visitors can read.

   HOW TO ADD A PROJECT WITH AN ARTICLE
   1. Copy the template below into the PROJECTS list.
   2. Put its images in  assets/projects/<slug>/
   3. Write the article in  projects/<slug>.md  (Markdown — see
      projects/portfolio-website.md for every supported feature) and point
      `article` at that file.  Leave `article` out for a card with no article.

   TEMPLATE
   {
     slug: 'my-project',            // unique, lowercase, no spaces (used in the URL)
     title: 'My project',
     category: 'digital',           // digital | visual | ideas
     year: '2026',
     theme: 'dark',                 // card colour: dark | peach | cream
     summary: 'One sentence shown on the card and at the top of the article.',
     details: 'Short text for the pop-up (only used when there is no article).',
     tags: ['HTML', 'CSS'],
     role: 'Design & development',  // optional, shown on the article page
     tools: ['Figma', 'PHP'],       // optional, shown on the article page
     link: 'https://example.com',   // optional "Open project" button
     linkLabel: 'Visit live site',  // optional button text
     cover: 'assets/projects/my-project/cover.jpg',  // optional: image on the card
                                    //   and at the top of the article
     graphic: { type: 'window', top: 'MAKE IT', bottom: 'MATTER.' },
                                    // used when there is no cover:
                                    //   { type:'window', top, bottom }
                                    //   { type:'shapes', text:'PLAY|WITH|IDEAS' }
                                    //   { type:'type',   top, bottom }
     article: 'projects/my-project.md'
   }
   ============================================================================= */
var PROJECTS = [
  {
    slug: 'digital-experiences',
    title: 'Digital experiences',
    category: 'digital',
    year: '2026',
    theme: 'dark',
    summary: 'Concept and interface work focused on clear, effortless interaction.',
    details: 'A collection of interface concepts exploring how technology can feel simple. Replace this text with the real story: the problem, your role, the tools you used and the result.',
    tags: ['UI', 'Concept', 'Web'],
    graphic: { type: 'window', top: 'MAKE IT', bottom: 'MATTER.' }
  },
  {
    slug: 'visual-experiments',
    title: 'Visual experiments',
    category: 'visual',
    year: '2026',
    theme: 'peach',
    summary: 'Shape, colour and type experiments in art direction.',
    details: 'Playful visual studies using bold shapes and typography. Replace this text with details about the idea, the process and where it was used.',
    tags: ['Art direction', 'Graphics'],
    graphic: { type: 'shapes', text: 'PLAY|WITH|IDEAS' }
  },
  {
    slug: 'ideas-in-progress',
    title: 'Ideas in progress',
    category: 'ideas',
    year: '2026',
    theme: 'cream',
    summary: 'Research and learning projects that are still taking shape.',
    details: 'Work that is still evolving: research, prototypes and learning notes. Replace this text as the project grows.',
    tags: ['Research', 'Learning'],
    graphic: { type: 'type', top: 'LESS,', bottom: 'BETTER.' }
  },
  {
    slug: 'portfolio-website',
    title: 'Portfolio website',
    category: 'digital',
    year: '2026',
    theme: 'dark',
    summary: 'This site: a responsive portfolio with certificates, ICT articles and project write-ups.',
    details: 'Built with HTML, Bootstrap and custom CSS. It includes an articles page where visitors can browse, filter and search ICT articles.',
    tags: ['HTML', 'CSS', 'JavaScript'],
    role: 'Design & development',
    tools: ['HTML', 'Bootstrap 5', 'Tailwind (CDN)', 'Vanilla JavaScript'],
    link: 'index.html',
    linkLabel: 'Open the site',
    cover: 'assets/projects/portfolio-website/home.jpg',
    article: 'projects/portfolio-website.md'
  }
];
