(function (blocks, element, blockEditor) {
    var el = element.createElement;
    var InnerBlocks = blockEditor.InnerBlocks;

    blocks.registerBlockType('tp-widget-cart/tp-widget', {
        title: 'TP Widget Cart',
        icon: 'smiley',
        category: 'common',
        edit: function () {
            return el(
                'div',
                { className: 'tp-widget-cart-editor' },
                'Este es un widget que se mostrará cerca del botón "Proceder al pago".'
            );
        },
        save: function () {
            return null; // Renderizado en PHP
        }
    });
}(
    window.wp.blocks,
    window.wp.element,
    window.wp.blockEditor
));