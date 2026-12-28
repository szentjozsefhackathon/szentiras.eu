# Bible illustrations TODO

Tracks which human-made (not AI generated), CC or public domain illustrations we can add to the Bible text.

## Baseline (2026-12-27, local database)

| Media type | Images | License |
|---|---|---|
| SweetPublishing | 2,997 | CC BY-SA 3.0 |
| ArabsForChrist | 9 (all in Luke) | CC BY-SA 3.0 |

This is essentially the whole Sweet Publishing set on Wikimedia Commons (2,999 images), so there is little more to get from there.

Gaps:

- Deuterocanonical books: no images for Tobit, Judith, 1–2 Maccabees, Wisdom, Sirach, Baruch.
- Minor prophets: only Jonah. Isaiah (5), Jeremiah (10) and Ezekiel (12) are thin.
- Psalms (9) and Revelation (12) are thin.
- Epistles: only 1–2 Timothy, Titus, James and 1 John have images.

## To do

- [ ] **Add Doré's English Bible.** Do this first, it fills the most gaps: Tobit, Judith, Maccabees, Baruch, Susanna, Amos, Micah, Isaiah, Jeremiah, Ezekiel.
  - Source: [Commons category](https://commons.wikimedia.org/wiki/Category:Doré's_English_Bible), 167 files, public domain. The sampled scans are 2,300–3,000 px wide.
  - [ ] Download the files, leaving out duplicates and strays.
  - [ ] Draft the verse mapping and have it reviewed before importing. [Wikipedia's list](https://en.wikipedia.org/wiki/Gustave_Doré's_illustrations_for_La_Grande_Bible_de_Tours) has Bible references, but for the 241-plate French edition, so its numbering doesn't match. Check the deuterocanonical references against our verse numbering.
  - [ ] Import with `szentiras:media` (files named `USX_chapter_verse.jpg`).
- [ ] **Add Schnorr von Carolsfeld, Die Bibel in Bildern.** Woodcuts in one consistent style across the Bible.
  - Source: [Commons category](https://commons.wikimedia.org/wiki/Category:Die_Bibel_in_Bildern_by_Julius_Schnorr_von_Carolsfeld), 250 files, public domain. Includes strays (book cover, at least one Doré).
  - Most file names have only a plate number, so the verse mapping has to come from elsewhere.
- [ ] **Consider the Mortier Bible for Revelation.** At least 19 Revelation prints, many with chapter and verse in the file name.
  - Source: [Commons category](https://commons.wikimedia.org/wiki/Category:Bible_de_Mortier), 138 files, mixed licenses: mostly CC BY-SA 3.0, some CC BY-SA 4.0, FAL and public domain.
  - The license is stored per media type, not per image, so it needs one media type per license.
- [ ] **Consider Tissot, The Life of Jesus Christ.** Color Gospel paintings. Low priority: we already have over 1,000 Gospel images, and the sampled scans are only 380–670 px wide.
  - Source: [Commons category](https://commons.wikimedia.org/wiki/Category:The_Life_of_Jesus_Christ_by_James_Tissot), 444 files, public domain.
- [ ] **Find individual artworks for the remaining gaps.** None of the sets above fixes Psalms, Wisdom, Sirach or most of the epistles.

## Rules for importing

- Check the license of every file. Only 50 files per set were sampled so far.
- Don't replace the Sweet Publishing images from FreeBibleimages: according to a search result (not checked on the site itself), they plan to recreate them with AI in 2026.
- Most [FreeBibleimages](https://www.freebibleimages.org/help/reuse/) sets are non-commercial, some are all rights reserved. Check the terms of each set.
- Tissot's Old Testament series was finished by other artists after his death in 1902, so check the rights picture by picture.
