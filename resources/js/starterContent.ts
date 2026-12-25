// Default branding and welcome copy, from starter-content.json at the project
// root. Edit that file (not this one) to rebrand a new project.
import content from '../../starter-content.json';

export interface WelcomeCopy {
    label: string;
    title: { line1: string; line2: string };
    tagline: string;
    buttons: { dashboard: string; login: string; register: string };
}

export interface StarterContent {
    app: { name: string; email: string; phone: string; address: string };
    seo: { meta_title: string; meta_description: string; meta_keywords: string };
    welcome: Record<string, WelcomeCopy>;
}

const starterContent: StarterContent = content;

export default starterContent;
