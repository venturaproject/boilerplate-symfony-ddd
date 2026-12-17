import { z } from 'zod'

const _emptyStringToUndefined = z.literal('').transform(() => undefined)

export const asOptional = <T>(schema: z.ZodType<T>) => schema.optional().or(_emptyStringToUndefined)

export const zodErrorMap: z.ZodErrorMap = (issue) => {
  const requiredMessage = 'This field is required.'

  if (issue.code === 'invalid_type' && (issue.input === undefined || issue.input === null)) {
    return requiredMessage
  }

  if (issue.code === 'invalid_format') {
    if (issue.format === 'email') return 'Please input a valid email address.'
    if (issue.format === 'url') return 'Please input a valid URL.'
  }

  if (issue.code === 'too_small' && issue.input === '') {
    return requiredMessage
  }

  return undefined
}

export { z }
