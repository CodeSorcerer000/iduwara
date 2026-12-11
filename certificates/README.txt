CERTIFICATES FOLDER
-------------------
Tip: you can manage everything from admin.php (upload, edit, reorder, delete).
The notes below explain how it works behind the scenes.

Copy your certificate PDF files into this folder. Certificate.php lists them
automatically (no code changes needed).

Title:  taken from the file name, e.g. "google-ux-design-certificate.pdf"
        shows as "Google Ux Design Certificate".

Optional: add a file named certificates.json in this folder to set nicer titles,
the issuing organisation, the date and the display order, e.g.

{
  "google-ux-design-certificate.pdf": {
    "title": "Google UX Design Professional Certificate",
    "issuer": "Google / Coursera",
    "date": "2025-06-14"
  }
}

Files listed in certificates.json appear first, in that order; any other PDFs
follow in alphabetical order.
