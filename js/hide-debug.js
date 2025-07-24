// IIFE to avoid polluting global scope
(function() {
  // Function to aggressively remove debug buttons
  function nukeDebugElements() {
    // Target selectors for debug elements
    const selectors = [
      // Cascade specific selectors
      '[id^="cascade-"]',
      '[class^="cascade-"]',
      '.cascade-buttons-container',
      'button[onclick*="sendElement"]',
      'button[onclick*="sendConsoleErrors"]',
      'div.cascade-buttons-container',
      'button.cascade-button',
      // More aggressive selectors
      'div[style*="position: fixed"][style*="bottom: 0"][style*="right: 0"]',
      'div[style*="z-index: 9999"]',
      'div[style*="position:fixed"][style*="bottom:0"]',
      'div[style*="position: absolute"][style*="bottom: 10px"][style*="right: 10px"]',
      // Fallback to any fixed position elements at the bottom right
      'div[style*="position: fixed"][style*="bottom:"][style*="right:"]'
    ];
    
    // Try different query methods
    try {
      // Method 1: Standard querySelector
      selectors.forEach(selector => {
        try {
          const elements = document.querySelectorAll(selector);
          elements.forEach(el => {
            try {
              // First hide it
              el.style.display = 'none !important';
              el.style.visibility = 'hidden !important';
              el.style.opacity = '0 !important';
              el.style.pointerEvents = 'none !important';
              el.style.position = 'absolute !important';
              el.style.zIndex = '-9999 !important';
              el.style.width = '0 !important';
              el.style.height = '0 !important';
              el.style.overflow = 'hidden !important';
              
              // Then try to remove it
              if (el.parentNode) {
                el.parentNode.removeChild(el);
              }
            } catch(err) {
              console.log('Error hiding element', err);
            }
          });
        } catch(err) {
          console.log('Error with selector', selector, err);
        }
      });
      
      // Method 2: Brute force approach - find all buttons
      document.querySelectorAll('button').forEach(btn => {
        const btnText = btn.innerText || btn.textContent;
        if (btnText && (btnText.includes('Send element') || btnText.includes('Send console errors'))) {
          // Find parent containers up to 3 levels up
          let parent = btn.parentNode;
          for (let i = 0; i < 3; i++) {
            if (parent) {
              parent.style.display = 'none';
              if (parent.parentNode) {
                parent.parentNode.removeChild(parent);
              }
              parent = parent.parentNode;
            }
          }
        }
      });
      
      // Method 3: Target by position - find elements at bottom right corner
      document.querySelectorAll('div').forEach(div => {
        const style = window.getComputedStyle(div);
        if (style.position === 'fixed' && 
            (style.bottom === '0px' || parseInt(style.bottom) < 20) && 
            (style.right === '0px' || parseInt(style.right) < 20)) {
          div.style.display = 'none';
          if (div.parentNode) {
            div.parentNode.removeChild(div);
          }
        }
      });
    } catch(err) {
      console.log('Error in nukeDebugElements', err);
    }
  }

  // Run immediately
  nukeDebugElements();

  // Run multiple times with increasing delays
  [10, 100, 500, 1000, 2000, 5000].forEach(delay => {
    setTimeout(nukeDebugElements, delay);
  });

  // Run when DOM is loaded
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', nukeDebugElements);
  }

  // Set up a mutation observer to catch dynamically added elements
  try {
    const observer = new MutationObserver(() => {
      nukeDebugElements();
    });

    // Start observing the document with configuration
    observer.observe(document.body, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ['style', 'class']
    });
  } catch(err) {
    console.log('Error setting up observer', err);
    // Fallback: just run periodically
    setInterval(nukeDebugElements, 1000);
  }
  
  // Also add CSS as a backup method
  const style = document.createElement('style');
  style.textContent = `
    [id^="cascade-"], 
    [class^="cascade-"], 
    .cascade-buttons-container,
    button[onclick*="sendElement"],
    button[onclick*="sendConsoleErrors"],
    div.cascade-buttons-container,
    button.cascade-button {
      display: none !important;
      visibility: hidden !important;
      opacity: 0 !important;
      pointer-events: none !important;
      position: absolute !important;
      z-index: -9999 !important;
      width: 0 !important;
      height: 0 !important;
      overflow: hidden !important;
    }
  `;
  document.head.appendChild(style);
})();
