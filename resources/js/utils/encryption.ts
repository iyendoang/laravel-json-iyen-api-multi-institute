import CryptoJS from 'crypto-js'

const SECRET_KEY = import.meta.env.VITE_SIDOEL_SECRET_KEY || 'your-secret-key'

/**
 * Enkripsi value (harus sama dengan backend)
 */
export function sidoelEncrypt(value: string): string | null {
  try {
    const key = CryptoJS.SHA256(SECRET_KEY)
    const iv = CryptoJS.lib.WordArray.random(16)

    const encrypted = CryptoJS.AES.encrypt(value, key, {
      iv: iv,
      mode: CryptoJS.mode.CBC,
      padding: CryptoJS.pad.Pkcs7
    })

    const ciphertext = encrypted.ciphertext

    // Combine: iv + ciphertext
    const combined = iv.clone().concat(ciphertext)

    return CryptoJS.enc.Base64.stringify(combined)
      .replace(/\+/g, '-')
      .replace(/\//g, '_')
      .replace(/=+$/, '')
  } catch {
    return null
  }
}

/**
 * Dekripsi value
 */
export function sidoelDecrypt(encryptedValue: string): string | null {
  try {
    const key = CryptoJS.SHA256(SECRET_KEY)

    const base64 = encryptedValue.replace(/-/g, '+').replace(/_/g, '/')
    const combined = CryptoJS.enc.Base64.parse(base64)

    // Extract iv (16 bytes / 4 words)
    const iv = CryptoJS.lib.WordArray.create(combined.words.slice(0, 4), 16)

    // Extract ciphertext
    const ciphertext = CryptoJS.lib.WordArray.create(
      combined.words.slice(4),
      combined.sigBytes - 16
    )

    const decrypted = CryptoJS.AES.decrypt(CryptoJS.lib.CipherParams.create({ ciphertext }), key, {
      iv,
      mode: CryptoJS.mode.CBC,
      padding: CryptoJS.pad.Pkcs7
    })

    const result = decrypted.toString(CryptoJS.enc.Utf8)
    return result || null
  } catch {
    return null
  }
}
