/** About page copy, edited at /admin/settings (SettingsService::aboutPage). */
export type AboutPageContent = {
    headline_line_1: string;
    headline_line_2: string;
    intro: string;
    heading: string;
    paragraph_1: string;
    paragraph_2: string;
    principles: { title: string; text: string }[];
    hero_image_alt: string;
    /** Null until an admin uploads one; the page then shows its bundled image. */
    hero_image_url: string | null;
};
