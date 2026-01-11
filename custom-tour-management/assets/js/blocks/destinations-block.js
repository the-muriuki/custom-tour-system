const { registerBlockType } = wp.blocks;
const { InspectorControls } = wp.editor;
const { PanelBody, TextControl, SelectControl, RangeControl, ColorPalette, BaseControl } = wp.components;

registerBlockType('cts/destinations', {
    title: 'Destinations',
    icon: 'location',
    category: 'urban-jay', // Updated to match your custom category
    
    attributes: {
        style: { type: 'string', default: 'style-1' },
        title: { type: 'string', default: 'Top Destinations' },
        subtitle: { type: 'string', default: 'Where To Go' },
        limit: { type: 'number', default: 6 },
        columns: { type: 'number', default: 3 }, // Fixed default to match PHP (3 not 6)
        brandColor: { type: 'string', default: '#846429' },
        secColor: { type: 'string', default: '#2c3e50' }
    },

    edit: function(props) {
        const { attributes, setAttributes } = props;
        
        // Color Palettes
        const brandColors = [ { name: 'Gold', color: '#846429' }, { name: 'Dark', color: '#2c3e50' }, { name: 'Green', color: '#27ae60' } ];

        return [
            wp.element.createElement(InspectorControls, { key: 'inspector' },
                wp.element.createElement(PanelBody, { title: 'Layout Settings', initialOpen: true },
                    wp.element.createElement(SelectControl, {
                        label: 'Style Template',
                        value: attributes.style,
                        options: [
                            { label: 'Style 1 (Circle Grid)', value: 'style-1' },
                            { label: 'Style 2 (Standard Card)', value: 'style-2' },
                            { label: 'Style 3 (Bold Overlay)', value: 'style-3' },
                            { label: 'Style 4 (Minimal List)', value: 'style-4' }
                        ],
                        onChange: (value) => setAttributes({ style: value })
                    }),
                    wp.element.createElement(RangeControl, {
                        label: 'Number of Items',
                        value: attributes.limit,
                        onChange: (value) => setAttributes({ limit: value }),
                        min: 1, max: 12
                    }),
                    wp.element.createElement(RangeControl, {
                        label: 'Columns',
                        value: attributes.columns,
                        onChange: (value) => setAttributes({ columns: value }),
                        min: 1, max: 4
                    })
                ),
                wp.element.createElement(PanelBody, { title: 'Content & Color', initialOpen: false },
                    wp.element.createElement(TextControl, {
                        label: 'Section Title',
                        value: attributes.title,
                        onChange: (value) => setAttributes({ title: value })
                    }),
                    wp.element.createElement(TextControl, {
                        label: 'Section Subtitle',
                        value: attributes.subtitle,
                        onChange: (value) => setAttributes({ subtitle: value })
                    }),
                    wp.element.createElement(BaseControl, { label: 'Primary Color' },
                        wp.element.createElement(ColorPalette, {
                            colors: brandColors,
                            value: attributes.brandColor,
                            onChange: (value) => setAttributes({ brandColor: value })
                        })
                    )
                )
            ),
            
            // Editor Preview
            wp.element.createElement('div', { 
                className: 'cts-block-preview',
                style: { padding: '30px', border: '1px dashed #ccc', background: '#f9f9f9', textAlign: 'center' }
            },
                wp.element.createElement('h4', { style: { color: attributes.brandColor, margin: 0 } }, attributes.subtitle),
                wp.element.createElement('h2', { style: { color: attributes.secColor, marginTop: '5px' } }, attributes.title),
                wp.element.createElement('p', { style: { fontSize: '11px', color: '#666' } }, 
                    `Rendering [${attributes.style}] with ${attributes.limit} items in ${attributes.columns} columns.`
                )
            )
        ];
    },
    
    save: function() { return null; }
});