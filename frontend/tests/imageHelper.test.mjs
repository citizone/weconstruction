// Run: node --test tests/imageHelper.test.mjs
// Node >= 22 strips TypeScript types, so the helper imports directly.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
  getImageSrcset,
  getOptimizedImageUrl,
  ladderWidthFor,
  storageImageBase,
} from '../app/utils/imageHelper.ts'

const master = 'https://admin.wecons.vn/storage/anh-website-wecons/5.jpg'

test('ladder snaps requested widths up to the next rung', () => {
  assert.equal(ladderWidthFor(120), 320)
  assert.equal(ladderWidthFor(550), 768)
  assert.equal(ladderWidthFor(1100), 1366)
  assert.equal(ladderWidthFor(3840), 2560)
})

test('any storage folder gets ladder variants, not the 4K master', () => {
  assert.equal(
    getOptimizedImageUrl(master, 550),
    'https://admin.wecons.vn/storage/anh-website-wecons/5-768xauto.webp',
  )
  assert.equal(
    getOptimizedImageUrl('projects-1/villa/hero.png', 120),
    'https://admin.wecons.vn/storage/projects-1/villa/hero-320xauto.webp',
  )
  assert.equal(
    getOptimizedImageUrl(master, 1920),
    'https://admin.wecons.vn/storage/anh-website-wecons/5-1920xauto.webp',
  )
})

test('srcset carries honest width descriptors for the full ladder', () => {
  assert.equal(
    getImageSrcset(master),
    [320, 480, 768, 1024, 1366, 1600, 1920, 2560]
      .map(w => `https://admin.wecons.vn/storage/anh-website-wecons/5-${w}xauto.webp ${w}w`)
      .join(', '),
  )
  assert.equal(
    getImageSrcset(master, [480, 800, 1100]),
    'https://admin.wecons.vn/storage/anh-website-wecons/5-480xauto.webp 480w, '
      + 'https://admin.wecons.vn/storage/anh-website-wecons/5-1024xauto.webp 1024w, '
      + 'https://admin.wecons.vn/storage/anh-website-wecons/5-1366xauto.webp 1366w',
  )
})

test('variant URLs resolve back to the same base', () => {
  assert.equal(
    storageImageBase('https://admin.wecons.vn/storage/news/a-640xauto.webp'),
    'https://admin.wecons.vn/storage/news/a',
  )
  assert.equal(storageImageBase('/images/pg.webp'), null)
  assert.equal(storageImageBase('https://images.unsplash.com/photo-1'), null)
})
