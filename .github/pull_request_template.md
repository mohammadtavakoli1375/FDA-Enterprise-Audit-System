# Pull Request

## 📋 Description

<!-- Provide a brief description of the changes in this PR -->

## 🔗 Related Issues

<!-- Link to related issues using keywords like "Closes #123" or "Fixes #456" -->
- Closes #
- Related to #

## 🚀 Type of Change

<!-- Mark the relevant option with an "x" -->

- [ ] 🐛 Bug fix (non-breaking change which fixes an issue)
- [ ] ✨ New feature (non-breaking change which adds functionality)
- [ ] 💥 Breaking change (fix or feature that would cause existing functionality to not work as expected)
- [ ] 📚 Documentation update
- [ ] 🔧 Configuration change
- [ ] 🧪 Test improvements
- [ ] ♻️ Code refactoring
- [ ] 🚀 Performance improvements
- [ ] 🔒 Security improvements
- [ ] 🎨 UI/UX improvements

## 📊 Testing

### Test Coverage
- [ ] Unit tests added/updated
- [ ] Integration tests added/updated
- [ ] E2E tests added/updated
- [ ] Manual testing completed

### Test Results
<!-- Include test results, coverage reports, or screenshots -->

```bash
# Backend Tests
✅ PHPUnit: X/X tests passed
✅ Coverage: X% (target: 70%)

# Frontend Tests  
✅ Vitest: X/X tests passed
✅ Coverage: X% (target: 60%)

# Static Analysis
✅ PHPStan: Level max passed
✅ Psalm: No errors
✅ ESLint: No errors
```

## 🔒 Security

- [ ] No sensitive data exposed
- [ ] Input validation implemented
- [ ] Authentication/authorization checked
- [ ] SQL injection prevention verified
- [ ] XSS protection implemented
- [ ] CSRF protection maintained
- [ ] Security headers configured

## 📈 Performance

- [ ] No performance regressions
- [ ] Database queries optimized
- [ ] Caching implemented where appropriate
- [ ] Bundle size impact assessed (frontend)
- [ ] Load testing completed (if applicable)

## 🎯 Quality Checklist

### Code Quality
- [ ] Code follows project style guidelines
- [ ] Self-review completed
- [ ] Code is self-documenting or well-commented
- [ ] No debug code or console.log statements
- [ ] Error handling implemented
- [ ] Edge cases considered

### Static Analysis
- [ ] PHPStan (level max) passes
- [ ] Psalm analysis passes
- [ ] ESLint passes with no errors
- [ ] TypeScript strict mode passes
- [ ] No code smells detected

### Documentation
- [ ] Code comments added where necessary
- [ ] API documentation updated (if applicable)
- [ ] README updated (if applicable)
- [ ] Migration notes provided (if applicable)

## 🗄️ Database Changes

<!-- If this PR includes database changes -->

- [ ] Migration scripts created
- [ ] Rollback scripts tested
- [ ] Data integrity maintained
- [ ] Indexes added/updated
- [ ] Performance impact assessed

### Migration Details
```sql
-- Include relevant migration SQL here
```

## 🌐 API Changes

<!-- If this PR includes API changes -->

- [ ] Backward compatibility maintained
- [ ] API documentation updated
- [ ] Versioning strategy followed
- [ ] Breaking changes documented

### API Endpoints Modified
- `GET /api/endpoint` - Description of changes
- `POST /api/endpoint` - Description of changes

## 🎨 UI/UX Changes

<!-- If this PR includes frontend changes -->

- [ ] Responsive design maintained
- [ ] Accessibility standards met (WCAG 2.1 AA)
- [ ] Cross-browser compatibility tested
- [ ] Mobile-first approach followed
- [ ] RTL support maintained (Persian/Arabic)

### Screenshots
<!-- Include before/after screenshots for UI changes -->

| Before | After |
|--------|-------|
| ![Before](url) | ![After](url) |

## 📱 PWA Impact

<!-- If this PR affects PWA functionality -->

- [ ] Service Worker updated
- [ ] Offline functionality maintained
- [ ] Cache strategy updated
- [ ] Manifest updated
- [ ] Push notifications working

## 🔄 Deployment

### Environment Variables
- [ ] No new environment variables
- [ ] New environment variables documented
- [ ] .env.example updated

### Dependencies
- [ ] No new dependencies
- [ ] New dependencies justified and documented
- [ ] Security audit passed for new dependencies

### Deployment Notes
<!-- Special deployment instructions or considerations -->

## 📊 Performance Metrics

<!-- Include performance test results if applicable -->

### Backend Performance
```
Endpoint: /api/example
Before: 250ms (p95)
After: 180ms (p95)
Improvement: 28%
```

### Frontend Performance
```
Lighthouse Score:
- Performance: 95/100
- Accessibility: 100/100
- Best Practices: 100/100
- SEO: 95/100
- PWA: 100/100
```

## 🧪 Test Plan

<!-- Describe how to test this PR -->

### Manual Testing Steps
1. Step 1
2. Step 2
3. Step 3

### Automated Testing
- [ ] All existing tests pass
- [ ] New tests added for new functionality
- [ ] Edge cases covered
- [ ] Error scenarios tested

## 📝 Additional Notes

<!-- Any additional information, concerns, or context -->

## 👥 Reviewers

<!-- Tag specific reviewers if needed -->

- @backend-team (for backend changes)
- @frontend-team (for frontend changes)
- @security-team (for security-related changes)
- @devops-team (for infrastructure changes)

---

## ✅ Final Checklist

<!-- Confirm before submitting -->

- [ ] I have performed a self-review of my code
- [ ] I have commented my code, particularly in hard-to-understand areas
- [ ] I have made corresponding changes to the documentation
- [ ] My changes generate no new warnings
- [ ] I have added tests that prove my fix is effective or that my feature works
- [ ] New and existing unit tests pass locally with my changes
- [ ] Any dependent changes have been merged and published
- [ ] I have checked my code and corrected any misspellings
- [ ] I have verified that my changes work in both development and production environments

---

**By submitting this PR, I confirm that:**
- The code follows the project's coding standards
- All tests pass and coverage requirements are met
- Security best practices have been followed
- The changes are ready for production deployment