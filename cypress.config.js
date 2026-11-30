
import { defineConfig } from 'cypress'
import plugins from './cypress/plugins/index.js'

export default defineConfig({
  e2e: {
    baseUrl: 'http://127.0.0.1:8000',
    setupNodeEvents(on, config) {
      return plugins(on, config)
    },
    excludeSpecPattern: ['cypress/e2e/interfaz_externa.cy.js'],
    defaultTimeout: 10000,
    pageLoadTimeout: 30000,
    screenshotOnRunFailure: true,
    video: false,
  },
})
