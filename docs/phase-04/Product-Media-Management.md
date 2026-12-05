# Product media management

Product records support ordered image and media references at product or variant scope. The staff image upload accepts validated JPEG/PNG within 4 MiB and bounded pixel dimensions. GD decodes and re-encodes cropped-to-fit-scale JPEG renditions at up to 1,200 and 400 pixels. The generated filename is opaque. Public retrieval checks both product taxonomy and media and variant publication, while files remain on the private disk. Existing Blade gallery presents active images and thumbnails.

Certificate PDFs are stored on the private disk and can be downloaded by staff with the explicit certificate permission. Published certificate metadata is independent of the private file. No fixture certificate claims are generated. The current admin file workflow supports image upload and PDF certificates. Video upload, approved 360-degree content and account-specific limits require additional validation.
