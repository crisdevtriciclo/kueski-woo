(function (blocks, element, blockEditor) {
    var el = element.createElement;
    var InnerBlocks = blockEditor.InnerBlocks;

    blocks.registerBlockType('kp-widget-cart/kp-widget', {
        title: 'TP Widget Cart',
        icon: 'smiley',
        category: 'common',
        edit: function () {
            return el(
                'div',
                { className: 'kp-widget-cart-editor' },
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