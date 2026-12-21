/**
 * Editor of the "Idee da sviluppare" (dashboard of the website backend, resources/views/livewire/dashboard-ideas.blade.php):
 * TinyMCE with text formatting, colours and highlighter, lists, tables and links. The HTML is cleaned on the
 * server (App\Support\TemplateHtml) when saved.
 */
// TinyMCE with its plugins (autolink, lists, advlist, link, table among them) from the module of the backend
// editor: one copy of the library (two modules importing it separately were bundled in the wrong order).
import tinymce from './tinymce';

/** Creates the editor in the textarea; resolves to the editor. */
export const mountIdeaEditor = async (textarea) => {
    const [editor] = await tinymce.init({
        target: textarea,
        license_key: 'gpl',
        promotion: false,
        branding: false,
        menubar: false,
        statusbar: false,
        height: 360,
        content_css: 'default',
        plugins: ['autolink', 'lists', 'advlist', 'link', 'table'],
        toolbar: 'undo redo | blocks fontsize | bold italic underline strikethrough | forecolor backcolor | removeformat | alignleft aligncenter alignright | bullist numlist outdent indent | table link hr',
        toolbar_mode: 'wrap',
        block_formats: 'Paragrafo=p; Titolo 1=h1; Titolo 2=h2; Titolo 3=h3',
        font_size_formats: '12px 14px 16px 18px 20px 24px',
        // The highlighter (backcolor): the colours of the gestionale editor first.
        color_map_background: ['FDE047', 'Giallo', '86EFAC', 'Verde', '93C5FD', 'Azzurro', 'F9A8D4', 'Rosa', 'FDBA74', 'Arancione'],
        link_default_target: '_blank',
        link_assume_external_targets: 'https',
        paste_as_text: false,
        relative_urls: false,
        content_style: 'body { font-family: ui-sans-serif, system-ui, sans-serif; font-size: 15px; }',
    });

    return editor;
};
