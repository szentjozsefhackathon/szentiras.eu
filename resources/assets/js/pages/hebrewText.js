import { initGreekWordPanel } from '../greekWordPanel.js';
import { applyHebrewAccents, initHebrewAccents } from '../hebrewAccents.js';
import { initVerseAnalysisToggles } from '../verseAnalysis.js';

initGreekWordPanel();
initHebrewAccents();
initVerseAnalysisToggles(target => applyHebrewAccents(target));

document.querySelector('.hebrewVerse.mark')?.scrollIntoView({ block: 'center' });
