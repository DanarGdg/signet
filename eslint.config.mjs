import js from '@eslint/js';
import globals from 'globals';

export default [
    {
        files: ['public/js/**/*.js'],
        ...js.configs.recommended,
        languageOptions: {
            ecmaVersion: 2022,
            sourceType: 'script',
            globals: {
                ...globals.browser,
                BASE_URL: 'readonly',
                PinInput: 'readonly',
                SIGNET_CSRF: 'writable',
                SignetModal: 'writable',
                SignetPinInput: 'writable',
                SignetSignaturePad: 'writable',
                buildAppUrl: 'writable',
                clearSignaturePad: 'writable',
                closeModal: 'writable',
                fetchNotificationsList: 'writable',
                hideLoading: 'writable',
                initPinInput: 'writable',
                initSignaturePad: 'writable',
                loadNotificationCount: 'writable',
                openChangeRouteModal: 'writable',
                openModal: 'writable',
                revalidateSelectedPdfIfAny: 'readonly',
                showLoading: 'writable',
            },
        },
        rules: {
            ...js.configs.recommended.rules,
            'indent': ['error', 4, { SwitchCase: 1 }],
            'no-redeclare': ['error', { builtinGlobals: false }],
            'no-unused-vars': ['warn', { vars: 'local', args: 'none', caughtErrors: 'none' }],
            'no-var': 'error',
            'prefer-const': 'error',
            'strict': ['error', 'safe'],
        },
    },
];
