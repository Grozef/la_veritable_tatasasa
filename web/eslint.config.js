import { globalIgnores } from 'eslint/config'
import { defineConfigWithVueTs, vueTsConfigs } from '@vue/eslint-config-typescript'
import pluginVue from 'eslint-plugin-vue'

// Gabarit create-vue : regles Vue « strongly-recommended » (V-T4 de la grille) + TypeScript.
export default defineConfigWithVueTs(
  { name: 'web/fichiers', files: ['**/*.{ts,mts,vue}'] },
  globalIgnores(['dist/**', 'coverage/**']),
  pluginVue.configs['flat/strongly-recommended'],
  vueTsConfigs.recommended,
)
