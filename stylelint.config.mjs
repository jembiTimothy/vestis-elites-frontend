export default {
  extends: ['stylelint-config-standard'],
  rules: {
    'declaration-no-important': null,
    'selector-max-id': null,
    'selector-class-pattern': null,
    'custom-property-pattern': null,
    'keyframes-name-pattern': null,
    'font-family-name-quotes': null,
    'color-function-notation': null,
    'alpha-value-notation': null,
    'media-feature-range-notation': null,
    'property-no-vendor-prefix': null,
    'value-no-vendor-prefix': null,
    'selector-pseudo-class-no-unknown': [true, { ignorePseudoClasses: ['focus-visible'] }],
  },
};
