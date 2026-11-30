=== Klarbild ===
Contributors: dobsonstudio
Tags: ai, images, label, media library, metadata
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find AI-generated images on upload, show a visible "KI" label and keep the IPTC note in every image size. Works locally, sends no data.

== Description ==

Klarbild helps you label AI-generated images on your WordPress site. It is built for the transparency rules of Art. 50 of the EU AI Act and for German-speaking sites: the visible label reads "KI" (German for AI).

**What Klarbild does**

* **Detection on upload.** Klarbild reads the provenance data of every new image (C2PA, IPTC DigitalSourceType, XMP and EXIF generator tags, PNG text chunks). It recognises the hints that tools like DALL-E, Midjourney, Firefly, Stable Diffusion and others leave in the file. Supported: JPEG, PNG, WebP, AVIF, GIF, HEIC.
* **AI status in the media library.** A new column shows the status (AI-generated, partly AI, unclear, no AI hint). Filter by status, change it per image or with bulk actions. A status set by hand always wins over detection.
* **Visible label.** Images marked as AI get a small "KI" label in a corner: images in posts and pages, galleries, cover blocks and featured images. The label is HTML on top of the image with an accessible name, the image file itself stays unchanged. Choose the corner and one of four colours.
* **Alt text note.** Optionally appends a short note such as "(KI-generiert)" to the alt text. Images with an empty alt text count as decorative and stay unchanged.
* **Provenance data in every size.** WordPress and many optimizers strip metadata when they create image sizes. Klarbild writes the IPTC note (as XMP) into every generated size again. The original upload is never modified.
* **Log with CSV export.** Every change of the AI status and every written IPTC note is logged with date, file and user. Administrators can filter the log and export it as CSV (UTF-8, opens in Excel).

**What Klarbild does not do**

* It does not decide for you whether an image needs a label. Many AI images carry no provenance data at all. Check them yourself and mark them by hand.
* It does not recognise labels that are burnt into the image, and it does not label images that a theme or page builder shows as a CSS background.
* It is not legal advice.

**Languages**

English and German (formal and informal) are included.

== Installation ==

1. Upload the plugin in Plugins > Add New > Upload Plugin, or search for "Klarbild".
2. Activate it.
3. Go to Settings > Klarbild and choose the corner and colour of the label.
4. Upload an image. The AI status shows up in the media library (list view) and in the attachment details.

Images that were uploaded before activation have no status yet. Open them in the attachment details and choose a status, or use the bulk action "AI status: back to automatic" for images Klarbild has already checked.

== Frequently Asked Questions ==

= Does Klarbild change my images? =

The original upload stays unchanged. If "Write the AI note (IPTC) into every image size" is on, Klarbild adds an XMP packet to the generated sizes (thumbnails, medium, large and so on) of images marked as AI. Existing XMP data is kept. The visible label is HTML and CSS, not part of the image.

= Why does an AI image show "No AI hint"? =

Detection only works if the file still contains provenance data. Screenshots, image editors, messengers and some upload tools remove it. Mark such images by hand.

= Which status do I use for photos edited with AI? =

Use "Edited with AI / partly AI". Klarbild shows the same "KI" label and, for the alt text, your text for partly AI images.

= Can I hide the label for certain images? =

Mark the image as "No AI image". Developers can use the filter `klarbild_show_label` (arguments: bool $show, int $attachment_id, string $context, where $context is "attachment", "content" or "cover").

= What happens when I delete the plugin? =

The settings are removed. The AI status of each image and the log table stay in the database on purpose, so the record of what was labeled is not lost.

= Does Klarbild work with page builders and image CDNs? =

Images that are output with the standard WordPress functions get the label. Builders that print their own image markup or use CSS backgrounds may not. Optimizers that rewrite image files after upload can remove the IPTC note again. Please tell us which setup you use.

= Is my site compliant with the EU AI Act after installing Klarbild? =

Klarbild is a tool for labeling. Whether and how you have to label an image depends on your case. Klarbild does not provide legal advice.

== Privacy ==

Klarbild does not send any data. It makes no external requests, sets no cookies and loads no external resources. Detection runs on your server.

The log (database table `wp_klarbild_log`) stores for every entry: date and time, attachment ID, file name, event, old and new status, source (detection or by hand), the user ID and the login name of the user who made the change. Login names are personal data. Only administrators can see and export the log. The table is kept when the plugin is deleted; remove it with a database tool if you no longer need it. Mention the log in your privacy policy if editors other than yourself work on the site.

== Changelog ==

= 0.1.0 =
* Detection on upload (C2PA, IPTC, XMP/EXIF generator tags, PNG text chunks).
* Media library column, filter and bulk actions, status in the attachment details.
* IPTC note (XMP) in every generated image size.
* Visible "KI" label as HTML overlay (content images, featured images, galleries, cover block) and optional alt text note.
* Log of all status changes and IPTC notes with CSV export.
* German translation (formal and informal).

== Upgrade Notice ==

= 0.1.0 =
First version.
