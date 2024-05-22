const kp_settings = window.wc.wcSettings.getSetting( 'kueski-gateway_data', {} );
const kp_label = window.wp.htmlEntities.decodeEntities( kp_settings.title ) || window.wp.i18n.__( 'Kueski Gateway', 'kueski-gateway' );
const KPContent = () => {
    return wp.element.createElement('div', {
        dangerouslySetInnerHTML: { __html: kp_settings.description || ''}
    });
};
const Kueski_Gateway = {
    name: 'kueski-gateway',
    label: kp_label,
    content: Object( window.wp.element.createElement )( KPContent, null ),
    edit: Object( window.wp.element.createElement )( KPContent, null ),
    canMakePayment: () => true,
    ariaLabel: kp_label,
    supports: {
        features: kp_settings.supports,
    },
};
window.wc.wcBlocksRegistry.registerPaymentMethod( Kueski_Gateway );