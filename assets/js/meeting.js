class SafeCoreMeeting {
  constructor(config) {
    this.roomId = config.roomId;
    this.userName = config.userName;
    this.userInitial = config.userInitial;
    this.userId = config.userId;
    this.csrfToken = config.csrfToken;
    this.isInstructor = config.isInstructor || false;
    this.classId = config.classId || '';
    this.durationMinutes = config.durationMinutes || 0;
    this.scheduledAt = config.scheduledAt || '';

    this.localStream = null;
    this.screenStream = null;
    this._screenMixedStream = null;
    this._screenMixAudioCtx = null;
    this.peer = null;
    this.peers = {};
    this.peerId = null;
    this.heartbeatInterval = null;
    this.lastChatId = 0;
    this.isMuted = false;
    this.isVideoOff = false;
    this.isScreenSharing = false;
    this.handRaised = false;
    this.isFullscreen = false;
    this.sidePanelOpen = false;
    this.sidePanelTab = 'participants';
    this.joined = false;

    this.mediaRecorder = null;
    this.recordedChunks = [];
    this.isRecording = false;
    this.recordingStartTime = null;
    this.recordingTimerInterval = null;
    this._recordingStream = null;

    this.selectedAudioDeviceId = null;
    this.selectedVideoDeviceId = null;
    this.selectedSpeakerDeviceId = null;
    this.availableDevices = { audioinput: [], videoinput: [], audiooutput: [] };
    this.settingsOpen = false;
    this.sessionParam = (new URLSearchParams(window.location.search)).get('PHPSESSID') || '';

    this._lastMuteAllTs = 0;
    this._previousParticipantIds = [];
    this._durationWarningShown = false;
    this._durationEndShown = false;
    this._durationCheckInterval = null;
    this._audioCtx = null;
    this.forceMuted = false;
    this.userAvatarUrl = config.userAvatarUrl || '';
    this._waitingRetryInterval = null;

    this.whiteboardOpen = false;
    this.whiteboardCanvas = null;
    this.whiteboardCtx = null;
    this.wbDrawing = false;
    this.wbColor = '#ffffff';
    this.wbSize = 3;
    this.wbTool = 'pen';
    this._wbSendTimeout = null;
    this._wbLastSent = '';
    this._expandedTileId = null;
    this._speakingAnalysers = {};
    this._speakingDetectionInterval = null;
    this._speakingAudioCtx = null;
  }

  getApiUrl(path) {
    if (this.sessionParam) {
      return path + (path.indexOf('?') !== -1 ? '&' : '?') + 'PHPSESSID=' + encodeURIComponent(this.sessionParam);
    }
    return path;
  }

  _getAudioCtx() {
    if (!this._audioCtx) {
      this._audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
    return this._audioCtx;
  }

  playSound(type) {
    try {
      var ctx = this._getAudioCtx();
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.connect(gain);
      gain.connect(ctx.destination);

      if (type === 'join') {
        osc.frequency.setValueAtTime(880, ctx.currentTime);
        osc.frequency.setValueAtTime(1100, ctx.currentTime + 0.1);
        gain.gain.setValueAtTime(0.15, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.25);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.25);
      } else if (type === 'leave') {
        osc.frequency.setValueAtTime(600, ctx.currentTime);
        osc.frequency.setValueAtTime(400, ctx.currentTime + 0.15);
        gain.gain.setValueAtTime(0.12, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.3);
      } else if (type === 'chat') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(1200, ctx.currentTime);
        gain.gain.setValueAtTime(0.08, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.15);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.15);
      } else if (type === 'mute') {
        osc.type = 'square';
        osc.frequency.setValueAtTime(500, ctx.currentTime);
        osc.frequency.setValueAtTime(400, ctx.currentTime + 0.1);
        gain.gain.setValueAtTime(0.1, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.2);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.2);
      } else if (type === 'warning') {
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(800, ctx.currentTime);
        gain.gain.setValueAtTime(0.15, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.5);
      }
    } catch (e) {}
  }

  async initPreview() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      console.warn('mediaDevices API not available (likely iframe restriction)');
      this.isVideoOff = true;
      this.isMuted = true;
      this.updatePreviewUI();
      const placeholder = document.querySelector('.preview-video-container .video-placeholder');
      const video = document.getElementById('previewVideo');
      if (placeholder) placeholder.style.display = 'flex';
      if (video) video.style.display = 'none';
      return;
    }
    try {
      this.localStream = await navigator.mediaDevices.getUserMedia({
        video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: 'user' },
        audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true }
      });
      const previewVideo = document.getElementById('previewVideo');
      if (previewVideo) {
        previewVideo.srcObject = this.localStream;
      }
    } catch (err) {
      console.warn('Camera/mic not available:', err);
      this.isVideoOff = true;
      this.updatePreviewUI();
      const placeholder = document.querySelector('.preview-video-container .video-placeholder');
      const video = document.getElementById('previewVideo');
      if (placeholder) placeholder.style.display = 'flex';
      if (video) video.style.display = 'none';
      try {
        this.localStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
      } catch (e) {
        console.warn('No media devices:', e);
      }
    }
  }

  async loadDeviceList() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
    try {
      const devices = await navigator.mediaDevices.enumerateDevices();
      this.availableDevices.audioinput = devices.filter(d => d.kind === 'audioinput');
      this.availableDevices.videoinput = devices.filter(d => d.kind === 'videoinput');
      this.availableDevices.audiooutput = devices.filter(d => d.kind === 'audiooutput');

      if (this.availableDevices.audioinput.length === 0 && this.localStream) {
        this.localStream.getAudioTracks().forEach((t, i) => {
          this.availableDevices.audioinput.push({
            deviceId: t.getSettings().deviceId || 'default',
            kind: 'audioinput',
            label: t.label || ('Microphone ' + (i + 1))
          });
        });
      }
      if (this.availableDevices.videoinput.length === 0 && this.localStream) {
        this.localStream.getVideoTracks().forEach((t, i) => {
          this.availableDevices.videoinput.push({
            deviceId: t.getSettings().deviceId || 'default',
            kind: 'videoinput',
            label: t.label || ('Camera ' + (i + 1))
          });
        });
      }
      if (this.availableDevices.audiooutput.length === 0) {
        this.availableDevices.audiooutput.push({
          deviceId: 'default',
          kind: 'audiooutput',
          label: 'Default Speaker'
        });
      }

      this.renderDeviceSelectors();
    } catch (e) {
      console.warn('Could not enumerate devices:', e);
    }
  }

  renderDeviceSelectors() {
    const micSelect = document.getElementById('micDeviceSelect');
    const camSelect = document.getElementById('camDeviceSelect');
    const spkSelect = document.getElementById('speakerDeviceSelect');

    if (micSelect) {
      micSelect.innerHTML = '';
      if (this.availableDevices.audioinput.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'No microphone found';
        micSelect.appendChild(opt);
      } else {
        this.availableDevices.audioinput.forEach((d, i) => {
          const opt = document.createElement('option');
          opt.value = d.deviceId;
          opt.textContent = d.label || ('Microphone ' + (i + 1));
          if (this.localStream) {
            const audioTrack = this.localStream.getAudioTracks()[0];
            if (audioTrack && audioTrack.getSettings().deviceId === d.deviceId) {
              opt.selected = true;
              this.selectedAudioDeviceId = d.deviceId;
            }
          }
          micSelect.appendChild(opt);
        });
      }
    }

    if (camSelect) {
      camSelect.innerHTML = '';
      if (this.availableDevices.videoinput.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'No camera found';
        camSelect.appendChild(opt);
      } else {
        this.availableDevices.videoinput.forEach((d, i) => {
          const opt = document.createElement('option');
          opt.value = d.deviceId;
          opt.textContent = d.label || ('Camera ' + (i + 1));
          if (this.localStream) {
            const videoTrack = this.localStream.getVideoTracks()[0];
            if (videoTrack && videoTrack.getSettings().deviceId === d.deviceId) {
              opt.selected = true;
              this.selectedVideoDeviceId = d.deviceId;
            }
          }
          camSelect.appendChild(opt);
        });
      }
    }

    if (spkSelect) {
      spkSelect.innerHTML = '';
      if (this.availableDevices.audiooutput.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'Default Speaker';
        spkSelect.appendChild(opt);
      } else {
        this.availableDevices.audiooutput.forEach((d, i) => {
          const opt = document.createElement('option');
          opt.value = d.deviceId;
          opt.textContent = d.label || ('Speaker ' + (i + 1));
          if (this.selectedSpeakerDeviceId === d.deviceId) {
            opt.selected = true;
          } else if (!this.selectedSpeakerDeviceId && d.deviceId === 'default') {
            opt.selected = true;
          }
          spkSelect.appendChild(opt);
        });
      }
    }
  }

  toggleSettings() {
    const overlay = document.getElementById('settingsOverlay');
    if (!overlay) return;
    this.settingsOpen = !this.settingsOpen;
    overlay.style.display = this.settingsOpen ? 'flex' : 'none';
    if (this.settingsOpen) {
      this.loadDeviceList();
    }
    const btn = document.getElementById('settingsBtn');
    if (btn) btn.classList.toggle('active', this.settingsOpen);
  }

  closeSettingsOutside(event) {
    if (event.target.id === 'settingsOverlay') {
      this.toggleSettings();
    }
  }

  async switchSpeakerDevice(deviceId) {
    if (!deviceId) return;
    this.selectedSpeakerDeviceId = deviceId;
    const videoGrid = document.getElementById('videoGrid');
    if (videoGrid) {
      const allVideos = videoGrid.querySelectorAll('video');
      allVideos.forEach(v => {
        if (v.setSinkId) {
          v.setSinkId(deviceId).catch(e => console.warn('Could not set speaker:', e));
        }
      });
    }
  }

  async switchAudioDevice(deviceId) {
    if (!deviceId || deviceId === this.selectedAudioDeviceId) return;
    this.selectedAudioDeviceId = deviceId;
    try {
      const newStream = await navigator.mediaDevices.getUserMedia({
        audio: { deviceId: { exact: deviceId }, echoCancellation: true, noiseSuppression: true, autoGainControl: true }
      });
      const newTrack = newStream.getAudioTracks()[0];
      if (this.localStream) {
        const oldTrack = this.localStream.getAudioTracks()[0];
        if (oldTrack) {
          this.localStream.removeTrack(oldTrack);
          oldTrack.stop();
        }
        this.localStream.addTrack(newTrack);
        newTrack.enabled = !this.isMuted;
      }
      if (this.joined) {
        this._attachSpeakingDetector('local', this.localStream);
        if (this.isScreenSharing) this._buildScreenMixedStream();
        this.refreshConnections();
      }
    } catch (e) {
      console.error('Failed to switch audio device:', e);
    }
  }

  async switchVideoDevice(deviceId) {
    if (!deviceId || deviceId === this.selectedVideoDeviceId) return;
    this.selectedVideoDeviceId = deviceId;
    try {
      const newStream = await navigator.mediaDevices.getUserMedia({
        video: { deviceId: { exact: deviceId }, width: { ideal: 1280 }, height: { ideal: 720 } }
      });
      const newTrack = newStream.getVideoTracks()[0];
      if (this.localStream) {
        const oldTrack = this.localStream.getVideoTracks()[0];
        if (oldTrack) {
          this.localStream.removeTrack(oldTrack);
          oldTrack.stop();
        }
        this.localStream.addTrack(newTrack);
        newTrack.enabled = !this.isVideoOff;
      }
      const previewVideo = document.getElementById('previewVideo');
      if (previewVideo && this.localStream) {
        previewVideo.srcObject = this.localStream;
      }
      if (this.joined && !this.isScreenSharing) {
        this.refreshConnections();
        const localTile = document.getElementById('tile-local');
        if (localTile) {
          const video = localTile.querySelector('video');
          if (video) video.srcObject = this.localStream;
        }
      }
    } catch (e) {
      console.error('Failed to switch video device:', e);
    }
  }

  updatePreviewUI() {
    const btn = document.getElementById('previewVideoBtn');
    if (btn && this.isVideoOff) {
      btn.classList.add('off');
      btn.innerHTML = '<i class="fas fa-video-slash"></i>';
    }
  }

  togglePreviewMic() {
    this.isMuted = !this.isMuted;
    if (this.localStream) {
      this.localStream.getAudioTracks().forEach(t => t.enabled = !this.isMuted);
    }
    const btn = document.getElementById('previewMicBtn');
    if (btn) {
      btn.classList.toggle('off', this.isMuted);
      btn.innerHTML = this.isMuted ? '<i class="fas fa-microphone-slash"></i>' : '<i class="fas fa-microphone"></i>';
    }
  }

  togglePreviewVideo() {
    this.isVideoOff = !this.isVideoOff;
    if (this.localStream) {
      this.localStream.getVideoTracks().forEach(t => t.enabled = !this.isVideoOff);
    }
    const btn = document.getElementById('previewVideoBtn');
    if (btn) {
      btn.classList.toggle('off', this.isVideoOff);
      btn.innerHTML = this.isVideoOff ? '<i class="fas fa-video-slash"></i>' : '<i class="fas fa-video"></i>';
    }
    const placeholder = document.querySelector('.preview-video-container .video-placeholder');
    const video = document.getElementById('previewVideo');
    if (placeholder && video) {
      placeholder.style.display = this.isVideoOff ? 'block' : 'none';
      video.style.display = this.isVideoOff ? 'none' : 'block';
    }
  }

  createDummyStream() {
    const canvas = document.createElement('canvas');
    canvas.width = 640;
    canvas.height = 480;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#1a1a2e';
    ctx.fillRect(0, 0, 640, 480);
    const stream = canvas.captureStream(1);
    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioCtx.createOscillator();
    const gain = audioCtx.createGain();
    gain.gain.value = 0;
    oscillator.connect(gain);
    const dest = audioCtx.createMediaStreamDestination();
    gain.connect(dest);
    oscillator.start();
    stream.addTrack(dest.stream.getAudioTracks()[0]);
    this._dummyCanvas = canvas;
    this._dummyAudioCtx = audioCtx;
    return stream;
  }

  async joinMeeting() {
    if (!this.localStream && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      try {
        this.localStream = await navigator.mediaDevices.getUserMedia({
          video: !this.isVideoOff ? { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: 'user' } : false,
          audio: !this.isMuted ? { echoCancellation: true, noiseSuppression: true, autoGainControl: true } : false
        });
      } catch (e) {
        console.warn('Could not get media for meeting:', e);
      }
    }

    if (!this.localStream) {
      this.localStream = this.createDummyStream();
      this.isVideoOff = true;
      this.isMuted = true;
    }

    document.getElementById('meetingPreview').style.display = 'none';
    document.getElementById('meetingRoom').style.display = 'flex';
    this.joined = true;

    this.initPeer();
    await this.loadDeviceList();

    if (navigator.mediaDevices && navigator.mediaDevices.ondevicechange !== undefined) {
      navigator.mediaDevices.ondevicechange = () => {
        this.loadDeviceList();
      };
    }

    this.startDurationWarning();
  }

  startDurationWarning() {
    if (!this.durationMinutes || !this.scheduledAt) return;
    var scheduledTime = new Date(this.scheduledAt.replace(' ', 'T')).getTime();
    if (isNaN(scheduledTime)) return;
    var endTime = scheduledTime + (this.durationMinutes * 60 * 1000);
    var warningTime = endTime - (5 * 60 * 1000);
    var self = this;

    this._durationCheckInterval = setInterval(function() {
      if (!self.joined) return;
      var now = Date.now();
      if (now >= warningTime && !self._durationWarningShown) {
        self._durationWarningShown = true;
        self.playSound('warning');
        self.showNotification('Meeting ends in 5 minutes', 'warning');
      }
      if (now >= endTime && !self._durationEndShown) {
        self._durationEndShown = true;
        self.showNotification('Scheduled meeting time has ended', 'danger');
      }
    }, 10000);
  }

  showNotification(message, type) {
    var el = document.createElement('div');
    el.className = 'meeting-notification ' + (type || 'info');
    el.innerHTML = '<i class="fas fa-info-circle me-2"></i>' + message;
    document.body.appendChild(el);
    setTimeout(function() { el.classList.add('show'); }, 10);
    setTimeout(function() {
      el.classList.remove('show');
      setTimeout(function() { el.remove(); }, 300);
    }, 5000);
  }

  initPeer() {
    const peerConfig = {
      config: {
        iceServers: [
          { urls: 'stun:stun.l.google.com:19302' },
          { urls: 'stun:stun1.l.google.com:19302' },
          { urls: 'stun:stun2.l.google.com:19302' },
        ]
      }
    };

    this.peer = new Peer(undefined, peerConfig);

    this.peer.on('open', (id) => {
      this.peerId = id;
      this.addLocalVideo();
      this.signalJoin();
      this.startHeartbeat();
    });

    this.peer.on('call', (call) => {
      call.answer(this._getStreamForCall());
      this.handleIncomingCall(call);
    });

    this.peer.on('error', (err) => {
      console.error('PeerJS error:', err);
    });
  }

  addLocalVideo() {
    const grid = document.getElementById('videoGrid');
    const tile = this.createVideoTile('local', this.userName, this.userInitial, true, this.userAvatarUrl, this.isInstructor ? 'instructor' : 'student');
    grid.appendChild(tile);

    const video = tile.querySelector('video');
    if (video && this.localStream && !this.isVideoOff) {
      video.srcObject = this.localStream;
      video.muted = true;
    }
    if (this.isVideoOff) {
      const v = tile.querySelector('video');
      const ph = tile.querySelector('.video-placeholder');
      if (v) v.style.display = 'none';
      if (ph) ph.style.display = 'flex';
    }
    if (this.localStream) {
      this._attachSpeakingDetector('local', this.localStream);
    }
    this._startSpeakingDetectionLoop();
    this.updateGridLayout();
  }

  _escHtml(str) {
    var d = document.createElement('div');
    d.textContent = str || '';
    return d.innerHTML;
  }

  createVideoTile(peerId, name, initial, isLocal = false, avatarUrl = '', role = '') {
    var safeName = this._escHtml(name);
    var safeInitial = this._escHtml(initial);
    var safeRole = this._escHtml(role);
    const tile = document.createElement('div');
    tile.className = 'video-tile';
    tile.id = 'tile-' + peerId;
    tile.setAttribute('data-name', name);

    var video = document.createElement('video');
    video.autoplay = true;
    video.playsInline = true;
    if (isLocal) video.muted = true;
    tile.appendChild(video);

    var ph = document.createElement('div');
    ph.className = 'video-placeholder';
    ph.style.display = 'none';
    if (avatarUrl) {
      var img = document.createElement('img');
      img.src = avatarUrl;
      img.alt = safeInitial;
      img.className = 'avatar-img';
      ph.appendChild(img);
    } else {
      var circle = document.createElement('div');
      circle.className = 'avatar-circle';
      circle.textContent = initial;
      ph.appendChild(circle);
    }
    var nameSpan = document.createElement('span');
    nameSpan.className = 'placeholder-name';
    nameSpan.textContent = name;
    ph.appendChild(nameSpan);
    tile.appendChild(ph);

    var hand = document.createElement('div');
    hand.className = 'hand-raised-icon';
    hand.style.display = 'none';
    hand.textContent = '\u270B';
    tile.appendChild(hand);

    var expandBtn = document.createElement('button');
    expandBtn.className = 'tile-expand-btn';
    expandBtn.innerHTML = '<i class="fas fa-expand"></i>';
    expandBtn.title = 'Expand';
    var self = this;
    expandBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      self.expandTile(peerId);
    });
    tile.appendChild(expandBtn);

    var overlay = document.createElement('div');
    overlay.className = 'tile-overlay';

    var tileName = document.createElement('span');
    tileName.className = 'tile-name';
    if (safeRole === 'instructor' || safeRole === 'admin') {
      var badge = document.createElement('span');
      badge.className = 'role-badge ' + safeRole;
      badge.textContent = safeRole === 'admin' ? 'Admin' : 'Instructor';
      tileName.appendChild(badge);
    }
    tileName.appendChild(document.createTextNode((isLocal ? '(You) ' : '') + name));
    overlay.appendChild(tileName);

    var icons = document.createElement('span');
    icons.className = 'tile-icons';
    var mic = document.createElement('i');
    mic.className = 'fas fa-microphone mic-icon';
    icons.appendChild(mic);
    overlay.appendChild(icons);

    tile.appendChild(overlay);
    return tile;
  }

  _updateTileInfo(tile, participant) {
    if (!tile || !participant) return;
    var currentName = tile.getAttribute('data-name');
    if (currentName && currentName !== 'Participant' && currentName === participant.name) return;

    tile.setAttribute('data-name', participant.name);

    var tileName = tile.querySelector('.tile-name');
    if (tileName) {
      tileName.innerHTML = '';
      var role = participant.role || 'student';
      if (role === 'instructor' || role === 'admin') {
        var badge = document.createElement('span');
        badge.className = 'role-badge ' + role;
        badge.textContent = role === 'admin' ? 'Admin' : 'Instructor';
        tileName.appendChild(badge);
      }
      tileName.appendChild(document.createTextNode(participant.name));
    }

    var placeholderName = tile.querySelector('.placeholder-name');
    if (placeholderName) placeholderName.textContent = participant.name;

    var ph = tile.querySelector('.video-placeholder');
    if (ph && participant.avatar_url) {
      var existingImg = ph.querySelector('.avatar-img');
      var existingCircle = ph.querySelector('.avatar-circle');
      if (!existingImg && existingCircle) {
        var img = document.createElement('img');
        img.src = participant.avatar_url;
        img.alt = participant.name.charAt(0).toUpperCase();
        img.className = 'avatar-img';
        ph.replaceChild(img, existingCircle);
      } else if (existingImg && existingImg.src !== participant.avatar_url) {
        existingImg.src = participant.avatar_url;
      }
    }
  }

  expandTile(peerId) {
    var tile = document.getElementById('tile-' + peerId);
    if (!tile) return;

    var existing = document.getElementById('tileFullscreenOverlay');
    if (existing) existing.remove();

    var overlay = document.createElement('div');
    overlay.className = 'tile-fullscreen-overlay';
    overlay.id = 'tileFullscreenOverlay';

    var srcVideo = tile.querySelector('video');
    var srcPh = tile.querySelector('.video-placeholder');
    var tileName = tile.getAttribute('data-name') || 'Participant';

    if (srcVideo && srcVideo.srcObject && srcVideo.style.display !== 'none') {
      var video = document.createElement('video');
      video.autoplay = true;
      video.playsInline = true;
      video.srcObject = srcVideo.srcObject;
      if (peerId === 'local') video.muted = true;
      overlay.appendChild(video);
    } else if (srcPh) {
      var phClone = srcPh.cloneNode(true);
      phClone.style.display = 'flex';
      overlay.appendChild(phClone);
    }

    var nameLabel = document.createElement('div');
    nameLabel.className = 'tile-fullscreen-name';
    nameLabel.textContent = tileName;
    overlay.appendChild(nameLabel);

    var toolbar = document.createElement('div');
    toolbar.className = 'tile-fullscreen-toolbar';

    var rotateBtn = document.createElement('button');
    rotateBtn.innerHTML = '<i class="fas fa-redo"></i>';
    rotateBtn.title = 'Rotate';
    var self = this;
    rotateBtn.addEventListener('click', function() {
      self.toggleExpandRotate(overlay, rotateBtn);
    });
    toolbar.appendChild(rotateBtn);

    var closeBtn = document.createElement('button');
    closeBtn.className = 'close-expand-btn';
    closeBtn.innerHTML = '<i class="fas fa-compress"></i>';
    closeBtn.title = 'Close';
    closeBtn.addEventListener('click', function() {
      self.closeExpandedTile();
    });
    toolbar.appendChild(closeBtn);

    overlay.appendChild(toolbar);

    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) {
        toolbar.style.display = toolbar.style.display === 'none' ? 'flex' : 'none';
        nameLabel.style.display = nameLabel.style.display === 'none' ? 'flex' : 'none';
      }
    });

    document.body.appendChild(overlay);
    this._expandedTileId = peerId;
  }

  closeExpandedTile() {
    var overlay = document.getElementById('tileFullscreenOverlay');
    if (overlay) overlay.remove();
    this._expandedTileId = null;
  }

  toggleExpandRotate(overlay, btn) {
    if (!overlay) return;
    var isRotated = overlay.classList.contains('rotated-view');
    overlay.classList.toggle('rotated-view', !isRotated);
    if (btn) btn.classList.toggle('active', !isRotated);
  }

  _getSpeakingAudioCtx() {
    if (!this._speakingAudioCtx) {
      this._speakingAudioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
    if (this._speakingAudioCtx.state === 'suspended') {
      this._speakingAudioCtx.resume().catch(function() {});
    }
    return this._speakingAudioCtx;
  }

  _attachSpeakingDetector(peerId, stream) {
    if (!stream || !stream.getAudioTracks().length) return;
    this._detachSpeakingDetector(peerId);
    try {
      var ctx = this._getSpeakingAudioCtx();
      var source = ctx.createMediaStreamSource(stream);
      var analyser = ctx.createAnalyser();
      analyser.fftSize = 512;
      analyser.smoothingTimeConstant = 0.4;
      source.connect(analyser);
      this._speakingAnalysers[peerId] = { source: source, analyser: analyser };
    } catch (e) {
      console.warn('Speaking detector error for', peerId, e);
    }
  }

  _detachSpeakingDetector(peerId) {
    var entry = this._speakingAnalysers[peerId];
    if (entry) {
      try { entry.source.disconnect(); } catch (e) {}
      try { entry.analyser.disconnect(); } catch (e) {}
      delete this._speakingAnalysers[peerId];
      var tile = document.getElementById('tile-' + peerId);
      if (tile) tile.classList.remove('speaking');
    }
  }

  _startSpeakingDetectionLoop() {
    if (this._speakingDetectionInterval) return;
    var self = this;
    var dataArray = new Uint8Array(256);
    this._speakingDetectionInterval = setInterval(function() {
      for (var pid in self._speakingAnalysers) {
        var entry = self._speakingAnalysers[pid];
        if (!entry || !entry.analyser) continue;
        entry.analyser.getByteFrequencyData(dataArray);
        var sum = 0;
        for (var i = 0; i < dataArray.length; i++) sum += dataArray[i];
        var avg = sum / dataArray.length;
        var tile = document.getElementById('tile-' + pid);
        if (tile) {
          if (avg > 15) {
            tile.classList.add('speaking');
          } else {
            tile.classList.remove('speaking');
          }
        }
      }
    }, 150);

    window.addEventListener('beforeunload', this._boundBeforeUnload = function() {
      self._stopSpeakingDetectionLoop();
    });
  }

  _stopSpeakingDetectionLoop() {
    if (this._speakingDetectionInterval) {
      clearInterval(this._speakingDetectionInterval);
      this._speakingDetectionInterval = null;
    }
    if (this._boundBeforeUnload) {
      window.removeEventListener('beforeunload', this._boundBeforeUnload);
      this._boundBeforeUnload = null;
    }
    for (var pid in this._speakingAnalysers) {
      this._detachSpeakingDetector(pid);
    }
    this._speakingAnalysers = {};
    if (this._speakingAudioCtx) {
      this._speakingAudioCtx.close().catch(function() {});
      this._speakingAudioCtx = null;
    }
  }

  handleIncomingCall(call) {
    const remotePeerId = call.peer;
    call.on('stream', (remoteStream) => {
      this._attachSpeakingDetector(remotePeerId, remoteStream);
      var existingTile = document.getElementById('tile-' + remotePeerId);
      if (existingTile) {
        var v = existingTile.querySelector('video');
        if (v) v.srcObject = remoteStream;
        return;
      }
      const participant = this.findParticipantByPeerId(remotePeerId);
      const name = participant ? participant.name : 'Participant';
      const initial = name.charAt(0).toUpperCase();
      const avatarUrl = participant ? (participant.avatar_url || '') : '';
      const role = participant ? (participant.role || 'student') : 'student';
      const tile = this.createVideoTile(remotePeerId, name, initial, false, avatarUrl, role);
      document.getElementById('videoGrid').appendChild(tile);
      const video = tile.querySelector('video');
      video.srcObject = remoteStream;
      this.updateGridLayout();
    });

    call.on('close', () => {
      this._detachSpeakingDetector(remotePeerId);
      const tile = document.getElementById('tile-' + remotePeerId);
      if (tile) tile.remove();
      delete this.peers[remotePeerId];
      this.updateGridLayout();
    });

    call.on('error', (err) => {
      console.warn('Incoming call error from', remotePeerId, err);
      delete this.peers[remotePeerId];
    });

    this.peers[remotePeerId] = call;
  }

  _getStreamForCall() {
    if (this.isScreenSharing && this._screenMixedStream) return this._screenMixedStream;
    if (this.isScreenSharing && this.screenStream) return this.screenStream;
    if (this.localStream) return this.localStream;
    var canvas = document.createElement('canvas');
    canvas.width = 1;
    canvas.height = 1;
    return canvas.captureStream(0);
  }

  _buildScreenMixedStream() {
    this._cleanupScreenMix();
    if (!this.screenStream) return;

    var videoTrack = this.screenStream.getVideoTracks()[0];
    if (!videoTrack) return;

    var screenAudioTracks = this.screenStream.getAudioTracks();
    var micTrack = this.localStream ? this.localStream.getAudioTracks()[0] : null;

    if (screenAudioTracks.length > 0 || micTrack) {
      try {
        var audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        var dest = audioCtx.createMediaStreamDestination();

        if (screenAudioTracks.length > 0) {
          var sysSource = audioCtx.createMediaStreamSource(new MediaStream([screenAudioTracks[0]]));
          sysSource.connect(dest);
        }

        if (micTrack) {
          var micSource = audioCtx.createMediaStreamSource(new MediaStream([micTrack]));
          micSource.connect(dest);
        }

        this._screenMixAudioCtx = audioCtx;
        this._screenMixedStream = new MediaStream([videoTrack, ...dest.stream.getAudioTracks()]);
      } catch (e) {
        console.warn('Could not mix screen audio:', e);
        this._screenMixedStream = this.screenStream;
      }
    } else {
      this._screenMixedStream = new MediaStream([videoTrack]);
      if (micTrack) this._screenMixedStream.addTrack(micTrack);
    }
  }

  _cleanupScreenMix() {
    if (this._screenMixAudioCtx) {
      this._screenMixAudioCtx.close().catch(() => {});
      this._screenMixAudioCtx = null;
    }
    this._screenMixedStream = null;
  }

  connectToPeer(remotePeerId) {
    if (this.peers[remotePeerId] || remotePeerId === this.peerId) return;

    const streamToSend = this._getStreamForCall();
    const call = this.peer.call(remotePeerId, streamToSend);
    if (!call) return;

    call.on('stream', (remoteStream) => {
      this._attachSpeakingDetector(remotePeerId, remoteStream);
      var existingTile = document.getElementById('tile-' + remotePeerId);
      if (existingTile) {
        var v = existingTile.querySelector('video');
        if (v) v.srcObject = remoteStream;
        return;
      }
      const participant = this.findParticipantByPeerId(remotePeerId);
      const name = participant ? participant.name : 'Participant';
      const initial = name.charAt(0).toUpperCase();
      const avatarUrl = participant ? (participant.avatar_url || '') : '';
      const role = participant ? (participant.role || 'student') : 'student';
      const tile = this.createVideoTile(remotePeerId, name, initial, false, avatarUrl, role);
      document.getElementById('videoGrid').appendChild(tile);
      const video = tile.querySelector('video');
      video.srcObject = remoteStream;
      this.updateGridLayout();
    });

    call.on('close', () => {
      this._detachSpeakingDetector(remotePeerId);
      const tile = document.getElementById('tile-' + remotePeerId);
      if (tile) tile.remove();
      delete this.peers[remotePeerId];
      this.updateGridLayout();
    });

    call.on('error', (err) => {
      console.warn('Peer call error with', remotePeerId, err);
      delete this.peers[remotePeerId];
    });

    this.peers[remotePeerId] = call;
  }

  refreshConnections() {
    if (!this._participants || this._participants.length === 0) {
      this.showNotification('No participants to reconnect to', 'info');
      return;
    }

    this.showNotification('Refreshing connections...', 'info');

    Object.values(this.peers).forEach(call => {
      try { call.close(); } catch (e) {}
    });
    this.peers = {};

    var grid = document.getElementById('videoGrid');
    if (grid) {
      var tiles = grid.querySelectorAll('.video-tile');
      tiles.forEach(tile => {
        if (tile.id !== 'tile-local') tile.remove();
      });
    }

    if (this.isScreenSharing && this.screenStream) {
      this._buildScreenMixedStream();
    }

    var localTile = document.getElementById('tile-local');
    if (localTile) {
      var video = localTile.querySelector('video');
      if (video) {
        if (this.isScreenSharing && this.screenStream) {
          video.srcObject = this.screenStream;
          video.style.display = 'block';
          var ph = localTile.querySelector('.video-placeholder');
          if (ph) ph.style.display = 'none';
          localTile.classList.add('screen-share');
        } else if (this.localStream) {
          video.srcObject = this.localStream;
          video.muted = true;
          if (this.isVideoOff) {
            video.style.display = 'none';
            var ph = localTile.querySelector('.video-placeholder');
            if (ph) ph.style.display = 'flex';
          } else {
            video.style.display = 'block';
            var ph = localTile.querySelector('.video-placeholder');
            if (ph) ph.style.display = 'none';
          }
          localTile.classList.remove('screen-share');
        }
      }
    }

    if (this._participants && this._participants.length > 0) {
      this._participants.forEach(p => {
        if (p.peer_id && p.peer_id !== this.peerId) {
          this.connectToPeer(p.peer_id);
        }
      });
    }

    this.updateGridLayout();
  }

  findParticipantByPeerId(peerId) {
    return this._participants?.find(p => p.peer_id === peerId) || null;
  }

  async signalJoin() {
    try {
      const res = await fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({
          action: 'join',
          room_id: this.roomId,
          peer_id: this.peerId,
        })
      });
      const data = await res.json();

      if (data.waiting) {
        this._showWaitingState(data.message || 'Waiting for instructor to start the meeting...');
        return;
      }

      this._hideWaitingState();

      if (data.ended) {
        this.showNotification('This meeting has ended', 'danger');
        setTimeout(() => { window.location.href = this.returnUrl || '/live-classes'; }, 2000);
        return;
      }
      if (data.success) {
        this._participants = data.participants;
        this._previousParticipantIds = data.participants.map(p => p.user_id);
        this.updateParticipantsList(data.participants);
        this.updateParticipantCount(data.participants.length);
        data.participants.forEach(p => {
          if (p.peer_id && p.peer_id !== this.peerId) {
            this.connectToPeer(p.peer_id);
          }
        });
        if (data.chat) {
          data.chat.forEach(c => this.addChatMessage(c));
          if (data.chat.length > 0) {
            this.lastChatId = data.chat[data.chat.length - 1].id;
          }
        }
        if (data.mute_all_ts) {
          this._lastMuteAllTs = data.mute_all_ts;
        }
        if (!this.isInstructor && data.force_muted) {
          this.forceMuted = true;
          if (!this.isMuted) this.toggleMic(true);
          var micBtn = document.getElementById('micBtn');
          if (micBtn) { micBtn.classList.add('force-muted'); micBtn.title = 'Muted by instructor'; }
        }
        if (data.whiteboard) {
          this._applyWhiteboard(data.whiteboard);
        }
      }
    } catch (err) {
      console.error('Join error:', err);
    }
  }

  _showWaitingState(message) {
    var waitingEl = document.getElementById('waitingOverlay');
    if (waitingEl) {
      waitingEl.style.display = 'flex';
      var msgEl = waitingEl.querySelector('.waiting-message');
      if (msgEl) msgEl.textContent = message;
    }

    var grid = document.getElementById('videoGrid');
    if (grid) grid.style.display = 'none';
    var controls = document.querySelector('.meeting-controls');
    if (controls) controls.style.display = 'none';

    if (!this._waitingRetryInterval) {
      var self = this;
      this._waitingRetryInterval = setInterval(function() {
        self.signalJoin();
      }, 5000);
    }
  }

  _hideWaitingState() {
    if (this._waitingRetryInterval) {
      clearInterval(this._waitingRetryInterval);
      this._waitingRetryInterval = null;
    }
    var waitingEl = document.getElementById('waitingOverlay');
    if (waitingEl) waitingEl.style.display = 'none';

    var grid = document.getElementById('videoGrid');
    if (grid) grid.style.display = '';
    var controls = document.querySelector('.meeting-controls');
    if (controls) controls.style.display = '';
  }

  startHeartbeat() {
    this.heartbeatInterval = setInterval(async () => {
      if (!this.joined) return;
      try {
        const res = await fetch(this.getApiUrl('/api/meeting'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
          body: JSON.stringify({
            action: 'heartbeat',
            room_id: this.roomId,
            peer_id: this.peerId,
            is_muted: this.isMuted,
            is_video_off: this.isScreenSharing ? false : this.isVideoOff,
            is_screen_sharing: this.isScreenSharing,
            hand_raised: this.handRaised,
            last_chat_id: this.lastChatId,
          })
        });
        const data = await res.json();
        if (data.success) {
          if (data.ended) {
            this.showNotification('The instructor has ended this meeting', 'danger');
            setTimeout(() => this._forceLeave(), 2000);
            return;
          }

          var currentIds = data.participants.map(p => p.user_id);
          var prevIds = this._previousParticipantIds || [];

          currentIds.forEach(id => {
            if (id !== this.userId && !prevIds.includes(id)) {
              var p = data.participants.find(x => x.user_id === id);
              this.playSound('join');
              if (p) this.showNotification(p.name + ' joined the meeting', 'info');
            }
          });
          prevIds.forEach(id => {
            if (id !== this.userId && !currentIds.includes(id)) {
              this.playSound('leave');
            }
          });
          this._previousParticipantIds = currentIds;

          if (data.mute_all_ts && data.mute_all_ts > this._lastMuteAllTs) {
            this._lastMuteAllTs = data.mute_all_ts;
            if (!this.isInstructor && !this.isMuted) {
              this.toggleMic(true);
              this.playSound('mute');
              this.showNotification('Instructor has muted all participants', 'warning');
            }
          }

          if (!this.isInstructor) {
            var wasForceMuted = this.forceMuted;
            this.forceMuted = !!data.force_muted;
            if (this.forceMuted && !this.isMuted) {
              this.toggleMic(true);
            }
            if (this.forceMuted) {
              var micBtn = document.getElementById('micBtn');
              if (micBtn) {
                micBtn.classList.add('force-muted');
                micBtn.title = 'Muted by instructor';
              }
            }
            if (!this.forceMuted && wasForceMuted) {
              var micBtn = document.getElementById('micBtn');
              if (micBtn) {
                micBtn.classList.remove('force-muted');
                micBtn.title = 'Toggle Microphone';
              }
              this.showNotification('Instructor has allowed unmuting', 'info');
            }
          }

          this._participants = data.participants;
          this.updateParticipantsList(data.participants);
          this.updateParticipantCount(data.participants.length);

          data.participants.forEach(p => {
            if (p.peer_id && p.peer_id !== this.peerId) {
              if (!this.peers[p.peer_id]) {
                this.connectToPeer(p.peer_id);
              } else if (!document.getElementById('tile-' + p.peer_id)) {
                this.peers[p.peer_id]?.close?.();
                delete this.peers[p.peer_id];
                this.connectToPeer(p.peer_id);
              }
            }
          });

          const activePeerIds = data.participants.map(p => p.peer_id).filter(id => id && id !== this.peerId);
          Object.keys(this.peers).forEach(pid => {
            if (!activePeerIds.includes(pid)) {
              this.peers[pid]?.close();
              delete this.peers[pid];
              const tile = document.getElementById('tile-' + pid);
              if (tile) tile.remove();
              this.updateGridLayout();
            }
          });

          data.participants.forEach(p => {
            const tileId = p.user_id === this.userId ? 'local' : p.peer_id;
            const tile = document.getElementById('tile-' + tileId);
            if (tile) {
              if (p.user_id !== this.userId) {
                this._updateTileInfo(tile, p);
              }

              const micIcon = tile.querySelector('.mic-icon');
              if (micIcon) {
                micIcon.className = p.is_muted ? 'fas fa-microphone-slash muted mic-icon' : 'fas fa-microphone mic-icon';
              }
              const hand = tile.querySelector('.hand-raised-icon');
              if (hand) {
                hand.style.display = p.hand_raised ? 'block' : 'none';
              }
              const video = tile.querySelector('video');
              const ph = tile.querySelector('.video-placeholder');
              if (p.user_id !== this.userId) {
                if (p.is_video_off) {
                  if (video) video.style.display = 'none';
                  if (ph) ph.style.display = 'flex';
                  tile.classList.remove('screen-share');
                } else {
                  if (video) video.style.display = 'block';
                  if (ph) ph.style.display = 'none';
                  if (p.is_screen_sharing) {
                    tile.classList.add('screen-share');
                  } else {
                    tile.classList.remove('screen-share');
                  }
                }
              }
            }
          });

          if (data.new_chats && data.new_chats.length > 0) {
            data.new_chats.forEach(c => {
              this.addChatMessage(c);
              this.lastChatId = Math.max(this.lastChatId, c.id);
            });
            var lastMsg = data.new_chats[data.new_chats.length - 1];
            if (lastMsg && lastMsg.user_id !== this.userId) {
              this.playSound('chat');
            }
          }

          if (data.whiteboard !== undefined) {
            this._applyWhiteboard(data.whiteboard);
          }
        }
      } catch (err) {
        console.error('Heartbeat error:', err);
      }
    }, 3000);
  }

  updateParticipantCount(count) {
    var el = document.getElementById('headerParticipantCount');
    if (el) el.textContent = count;
  }

  updateParticipantsList(participants) {
    const list = document.getElementById('participantsList');
    if (!list) return;

    const count = document.getElementById('participantCount');
    if (count) count.textContent = participants.length;

    list.innerHTML = '';
    participants.forEach(p => {
      const initial = p.name ? p.name.charAt(0).toUpperCase() : '?';
      const isYou = p.user_id === this.userId;

      var item = document.createElement('div');
      item.className = 'participant-item';

      var avatar = document.createElement('div');
      avatar.className = 'participant-avatar';
      if (p.avatar_url) {
        var img = document.createElement('img');
        img.src = p.avatar_url;
        img.alt = initial;
        avatar.appendChild(img);
      } else {
        avatar.textContent = initial;
      }
      item.appendChild(avatar);

      var info = document.createElement('div');
      info.className = 'participant-info';
      var nameEl = document.createElement('div');
      nameEl.className = 'participant-name';
      nameEl.textContent = p.name + (isYou ? ' (You)' : '');
      info.appendChild(nameEl);
      var roleEl = document.createElement('div');
      roleEl.className = 'participant-role';
      roleEl.textContent = p.role;
      info.appendChild(roleEl);
      item.appendChild(info);

      var status = document.createElement('div');
      status.className = 'participant-status';
      var micI = document.createElement('i');
      micI.className = p.is_muted ? 'fas fa-microphone-slash text-danger' : 'fas fa-microphone text-success';
      status.appendChild(micI);
      if (p.hand_raised) {
        var handSpan = document.createElement('span');
        handSpan.style.fontSize = '1rem';
        handSpan.textContent = '\u270B';
        status.appendChild(handSpan);
      }
      item.appendChild(status);

      list.appendChild(item);
    });
  }

  addChatMessage(chat) {
    const container = document.getElementById('chatMessages');
    if (!container) return;

    const isMe = chat.user_id === this.userId;
    const div = document.createElement('div');
    div.className = 'chat-msg' + (isMe ? ' own' : '');

    var sender = document.createElement('div');
    sender.className = 'chat-sender';
    sender.textContent = chat.name + (isMe ? ' (You)' : '');
    div.appendChild(sender);

    var text = document.createElement('div');
    text.className = 'chat-text';
    text.textContent = chat.message;
    div.appendChild(text);

    var time = document.createElement('div');
    time.className = 'chat-time';
    time.textContent = chat.time;
    div.appendChild(time);

    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
  }

  async sendChatMessage() {
    const input = document.getElementById('chatInput');
    if (!input) return;
    const message = input.value.trim();
    if (!message) return;
    input.value = '';

    try {
      const res = await fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({
          action: 'chat',
          room_id: this.roomId,
          message: message,
        })
      });
      const data = await res.json();
      if (data.success) {
        this.lastChatId = Math.max(this.lastChatId, data.chat_id);
        this.addChatMessage({
          id: data.chat_id,
          user_id: this.userId,
          name: this.userName,
          message: message,
          time: new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: false }),
        });
      }
    } catch (err) {
      console.error('Chat send error:', err);
    }
  }

  _updateCtrlBtn(btn, isOff, iconOn, iconOff) {
    if (!btn) return;
    btn.classList.toggle('off', isOff);
    var icon = btn.querySelector('i');
    if (icon) {
      icon.className = isOff ? iconOff : iconOn;
    } else {
      btn.innerHTML = '<i class="' + (isOff ? iconOff : iconOn) + '"></i>';
      var lbl = btn.getAttribute('data-label');
      if (lbl) { var s = document.createElement('span'); s.className = 'ctrl-label'; s.textContent = lbl; btn.appendChild(s); }
    }
  }

  toggleMic(forceOff = false) {
    if (!forceOff && this.forceMuted && this.isMuted) {
      this.showNotification('You are muted by the instructor', 'warning');
      return;
    }
    if (forceOff) {
      this.isMuted = true;
    } else {
      this.isMuted = !this.isMuted;
    }
    if (this.localStream) {
      this.localStream.getAudioTracks().forEach(t => t.enabled = !this.isMuted);
    }
    this._updateCtrlBtn(document.getElementById('micBtn'), this.isMuted, 'fas fa-microphone', 'fas fa-microphone-slash');
  }

  toggleVideo() {
    this.isVideoOff = !this.isVideoOff;
    if (this.localStream) {
      this.localStream.getVideoTracks().forEach(t => t.enabled = !this.isVideoOff);
    }
    this._updateCtrlBtn(document.getElementById('videoBtn'), this.isVideoOff, 'fas fa-video', 'fas fa-video-slash');

    const localTile = document.getElementById('tile-local');
    if (localTile) {
      const video = localTile.querySelector('video');
      const ph = localTile.querySelector('.video-placeholder');
      if (video) video.style.display = this.isVideoOff ? 'none' : 'block';
      if (ph) ph.style.display = this.isVideoOff ? 'flex' : 'none';
    }
  }

  async toggleScreenShare() {
    if (!this.isInstructor) {
      this.showNotification('Only the instructor can share screen', 'warning');
      return;
    }
    if (this.isScreenSharing) {
      if (this.screenStream) {
        this.screenStream.getTracks().forEach(t => t.stop());
        this.screenStream = null;
      }
      this._cleanupScreenMix();
      this.isScreenSharing = false;

      const localTile = document.getElementById('tile-local');
      if (localTile) localTile.classList.remove('screen-share');
      const video = localTile?.querySelector('video');
      if (video && this.localStream) {
        video.srcObject = this.localStream;
        if (this.isVideoOff) {
          video.style.display = 'none';
          const ph = localTile?.querySelector('.video-placeholder');
          if (ph) ph.style.display = 'flex';
        }
      }

      this._updateCtrlBtn(document.getElementById('screenBtn'), false, 'fas fa-desktop', 'fas fa-desktop');
      var screenBtn = document.getElementById('screenBtn');
      if (screenBtn) screenBtn.classList.remove('active');

      this.refreshConnections();
    } else {
      try {
        this.screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true });
        this.isScreenSharing = true;

        this._buildScreenMixedStream();

        var hasScreenAudio = this.screenStream.getAudioTracks().length > 0;
        if (!hasScreenAudio) {
          this.showNotification('Tip: Check "Share audio" in the browser dialog to share system sound', 'warning');
        }

        const screenTrack = this.screenStream.getVideoTracks()[0];
        const localTile = document.getElementById('tile-local');
        if (localTile) localTile.classList.add('screen-share');
        const video = localTile?.querySelector('video');
        if (video) {
          video.srcObject = this.screenStream;
          video.style.display = 'block';
          const ph = localTile?.querySelector('.video-placeholder');
          if (ph) ph.style.display = 'none';
        }

        screenTrack.onended = () => this.toggleScreenShare();

        var screenBtn = document.getElementById('screenBtn');
        if (screenBtn) screenBtn.classList.add('active');

        this.refreshConnections();
      } catch (err) {
        console.warn('Screen share error:', err);
      }
    }
    this.updateGridLayout();
  }

  toggleHand() {
    this.handRaised = !this.handRaised;
    const btn = document.getElementById('handBtn');
    if (btn) btn.classList.toggle('active', this.handRaised);
    const localTile = document.getElementById('tile-local');
    if (localTile) {
      const hand = localTile.querySelector('.hand-raised-icon');
      if (hand) hand.style.display = this.handRaised ? 'block' : 'none';
    }
  }

  toggleSidePanel(tab) {
    const panel = document.getElementById('sidePanel');
    if (!panel) return;

    if (this.sidePanelOpen && this.sidePanelTab === tab) {
      panel.classList.add('hidden');
      this.sidePanelOpen = false;
    } else {
      panel.classList.remove('hidden');
      this.sidePanelOpen = true;
      this.sidePanelTab = tab;
    }

    const pPanel = document.getElementById('panelParticipants');
    const cPanel = document.getElementById('panelChat');
    if (pPanel) pPanel.style.display = tab === 'participants' ? 'block' : 'none';
    if (cPanel) cPanel.style.display = tab === 'chat' ? 'flex' : 'none';

    const tabs = document.querySelectorAll('.side-panel-tabs button');
    tabs.forEach(t => {
      t.classList.toggle('active', t.getAttribute('data-panel-tab') === tab);
    });

    const pBtn = document.getElementById('participantsBtn');
    const cBtn = document.getElementById('chatBtn');
    if (pBtn) pBtn.classList.toggle('active', this.sidePanelOpen && tab === 'participants');
    if (cBtn) cBtn.classList.toggle('active', this.sidePanelOpen && tab === 'chat');

    this.updateGridLayout();
  }

  toggleFullscreen() {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen().catch(() => {});
      this.isFullscreen = true;
    } else {
      document.exitFullscreen().catch(() => {});
      this.isFullscreen = false;
    }
    const btn = document.getElementById('fullscreenBtn');
    if (btn) {
      btn.innerHTML = this.isFullscreen ? '<i class="fas fa-compress"></i>' : '<i class="fas fa-expand"></i>';
    }
  }

  updateGridLayout() {
    const grid = document.getElementById('videoGrid');
    if (!grid) return;
    const count = grid.children.length;
    grid.className = 'video-grid';
    if (count <= 1) grid.classList.add('grid-1');
    else if (count === 2) grid.classList.add('grid-2');
    else if (count === 3) grid.classList.add('grid-3');
    else if (count === 4) grid.classList.add('grid-4');
    else if (count <= 6) grid.classList.add('grid-6');
    else grid.classList.add('grid-many');
  }

  async toggleRecording() {
    if (!this.isInstructor) {
      this.showNotification('Only the instructor can record', 'warning');
      return;
    }
    if (this.isRecording) {
      this.stopRecording();
      return;
    }
    await this.startRecording();
  }

  async startRecording() {
    try {
      this._recordingStream = await navigator.mediaDevices.getDisplayMedia({
        video: { displaySurface: 'browser' },
        audio: true,
        preferCurrentTab: true,
      });

      var hasRecordAudio = this._recordingStream.getAudioTracks().length > 0;

      if (this.localStream) {
        var micTrack = this.localStream.getAudioTracks()[0];
        if (micTrack) {
          var audioCtx = new (window.AudioContext || window.webkitAudioContext)();
          var dest = audioCtx.createMediaStreamDestination();

          var micSource = audioCtx.createMediaStreamSource(new MediaStream([micTrack]));
          micSource.connect(dest);

          var systemAudioTracks = this._recordingStream.getAudioTracks();
          if (systemAudioTracks.length > 0) {
            var sysSource = audioCtx.createMediaStreamSource(new MediaStream([systemAudioTracks[0]]));
            sysSource.connect(dest);
          }

          var mixedStream = new MediaStream([
            ...this._recordingStream.getVideoTracks(),
            ...dest.stream.getAudioTracks()
          ]);
          this._recordAudioCtx = audioCtx;
          this.mediaRecorder = new MediaRecorder(mixedStream, {
            mimeType: MediaRecorder.isTypeSupported('video/webm;codecs=vp9,opus') ? 'video/webm;codecs=vp9,opus' : 'video/webm'
          });
        } else {
          this.mediaRecorder = new MediaRecorder(this._recordingStream, {
            mimeType: MediaRecorder.isTypeSupported('video/webm;codecs=vp9,opus') ? 'video/webm;codecs=vp9,opus' : 'video/webm'
          });
        }
      } else {
        this.mediaRecorder = new MediaRecorder(this._recordingStream, {
          mimeType: MediaRecorder.isTypeSupported('video/webm;codecs=vp9,opus') ? 'video/webm;codecs=vp9,opus' : 'video/webm'
        });
      }

      this.recordedChunks = [];
      this.mediaRecorder.ondataavailable = (e) => {
        if (e.data.size > 0) this.recordedChunks.push(e.data);
      };
      this.mediaRecorder.onstop = () => {
        this.downloadRecording();
      };

      this._recordingStream.getVideoTracks()[0].onended = () => {
        if (this.isRecording) this.stopRecording();
      };

      this.mediaRecorder.start(1000);
      this.isRecording = true;
      this.recordingStartTime = Date.now();

      const btn = document.getElementById('recordBtn');
      if (btn) {
        btn.classList.add('recording');
        var icon = btn.querySelector('i');
        if (icon) icon.className = 'fas fa-stop';
        btn.title = 'Stop Recording';
      }

      const indicator = document.getElementById('recordingIndicator');
      if (indicator) indicator.style.display = 'flex';

      this.recordingTimerInterval = setInterval(() => {
        const elapsed = Math.floor((Date.now() - this.recordingStartTime) / 1000);
        const m = Math.floor(elapsed / 60).toString().padStart(2, '0');
        const s = (elapsed % 60).toString().padStart(2, '0');
        const timerEl = document.getElementById('recordingTimer');
        if (timerEl) timerEl.textContent = m + ':' + s;
      }, 1000);

      if (!hasRecordAudio) {
        this.showNotification('Recording started. Tip: Check "Share audio" for system sound', 'warning');
      } else {
        this.showNotification('Recording started - capturing screen & audio', 'info');
      }
    } catch (err) {
      console.error('Recording error:', err);
      this.showNotification('Could not start recording. Please allow screen sharing.', 'warning');
    }
  }

  stopRecording() {
    if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
      this.mediaRecorder.stop();
    }

    this.isRecording = false;

    if (this._recordingStream) {
      this._recordingStream.getTracks().forEach(t => t.stop());
      this._recordingStream = null;
    }

    if (this._recordAudioCtx) {
      this._recordAudioCtx.close().catch(() => {});
      this._recordAudioCtx = null;
    }

    const btn = document.getElementById('recordBtn');
    if (btn) {
      btn.classList.remove('recording');
      var icon = btn.querySelector('i');
      if (icon) icon.className = 'fas fa-circle';
      btn.title = 'Start Recording';
    }

    const indicator = document.getElementById('recordingIndicator');
    if (indicator) indicator.style.display = 'none';

    if (this.recordingTimerInterval) {
      clearInterval(this.recordingTimerInterval);
      this.recordingTimerInterval = null;
    }
  }

  downloadRecording() {
    if (this.recordedChunks.length === 0) return;

    const blob = new Blob(this.recordedChunks, { type: 'video/webm' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    const now = new Date();
    const dateStr = now.getFullYear() + '-' +
      String(now.getMonth() + 1).padStart(2, '0') + '-' +
      String(now.getDate()).padStart(2, '0') + '_' +
      String(now.getHours()).padStart(2, '0') + '-' +
      String(now.getMinutes()).padStart(2, '0');

    a.href = url;
    a.download = 'SafeCore_Recording_' + dateStr + '.webm';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);

    setTimeout(() => URL.revokeObjectURL(url), 5000);
    this.recordedChunks = [];
    this.showNotification('Recording saved!', 'info');
  }

  async muteAll() {
    if (!this.isInstructor) return;
    try {
      await fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({ action: 'mute-all', room_id: this.roomId })
      });
      this.showNotification('All participants have been muted', 'info');
      var muteBtn = document.getElementById('muteAllBtn');
      if (muteBtn) muteBtn.style.display = 'none';
      var unmuteBtn = document.getElementById('unmuteAllBtn');
      if (unmuteBtn) unmuteBtn.style.display = 'flex';
    } catch (e) {
      console.error('Mute all error:', e);
    }
  }

  async unmuteAll() {
    if (!this.isInstructor) return;
    try {
      await fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({ action: 'unmute-all', room_id: this.roomId })
      });
      this.showNotification('All participants can now unmute', 'info');
      var muteBtn = document.getElementById('muteAllBtn');
      if (muteBtn) muteBtn.style.display = 'flex';
      var unmuteBtn = document.getElementById('unmuteAllBtn');
      if (unmuteBtn) unmuteBtn.style.display = 'none';
    } catch (e) {
      console.error('Unmute all error:', e);
    }
  }

  async endMeetingForAll() {
    if (!this.isInstructor) return;
    if (!confirm('Are you sure you want to end this meeting for everyone?')) return;

    try {
      await fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({ action: 'end-meeting', room_id: this.roomId })
      });

      if (this.classId) {
        await fetch(this.getApiUrl('/api/live_classes'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
          body: JSON.stringify({ action: 'update-status', id: this.classId, status: 'completed' })
        });
      }
    } catch (e) {}

    this._forceLeave();
  }

  async _forceLeave() {
    this.joined = false;
    this.closeExpandedTile();
    this._stopSpeakingDetectionLoop();
    clearInterval(this.heartbeatInterval);
    if (this._durationCheckInterval) clearInterval(this._durationCheckInterval);
    if (this._waitingRetryInterval) { clearInterval(this._waitingRetryInterval); this._waitingRetryInterval = null; }

    if (this.isRecording) {
      this.stopRecording();
      await new Promise(resolve => setTimeout(resolve, 500));
    }

    try {
      await fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({ action: 'leave', room_id: this.roomId })
      });
    } catch (e) {}

    if (this.localStream) {
      this.localStream.getTracks().forEach(t => t.stop());
    }
    if (this.screenStream) {
      this.screenStream.getTracks().forEach(t => t.stop());
    }
    this._cleanupScreenMix();
    Object.values(this.peers).forEach(call => call.close());
    this.peers = {};
    if (this.peer) this.peer.destroy();

    var sid = (new URLSearchParams(window.location.search)).get('PHPSESSID');
    var backUrl = document.referrer || '/';
    if (sid && backUrl.indexOf('PHPSESSID') === -1) {
      backUrl += (backUrl.indexOf('?') !== -1 ? '&' : '?') + 'PHPSESSID=' + encodeURIComponent(sid);
    }
    window.location.href = backUrl;
  }

  async leaveMeeting() {
    if (this.isRecording) {
      this.stopRecording();
      await new Promise(resolve => setTimeout(resolve, 500));
    }

    this.joined = false;
    this.closeExpandedTile();
    this._stopSpeakingDetectionLoop();
    clearInterval(this.heartbeatInterval);
    if (this._durationCheckInterval) clearInterval(this._durationCheckInterval);
    if (this._waitingRetryInterval) { clearInterval(this._waitingRetryInterval); this._waitingRetryInterval = null; }

    try {
      await fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({ action: 'leave', room_id: this.roomId })
      });
    } catch (e) {}

    if (this.isInstructor && this.classId) {
      try {
        await fetch(this.getApiUrl('/api/live_classes'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
          body: JSON.stringify({ action: 'update-status', id: this.classId, status: 'scheduled' })
        });
      } catch (e) {}
    }

    if (this.localStream) {
      this.localStream.getTracks().forEach(t => t.stop());
    }
    if (this.screenStream) {
      this.screenStream.getTracks().forEach(t => t.stop());
    }
    this._cleanupScreenMix();

    Object.values(this.peers).forEach(call => call.close());
    this.peers = {};

    if (this.peer) {
      this.peer.destroy();
    }

    var sid = (new URLSearchParams(window.location.search)).get('PHPSESSID');
    var backUrl = document.referrer || '/';
    if (sid && backUrl.indexOf('PHPSESSID') === -1) {
      backUrl += (backUrl.indexOf('?') !== -1 ? '&' : '?') + 'PHPSESSID=' + encodeURIComponent(sid);
    }
    window.location.href = backUrl;
  }

  toggleWhiteboard() {
    this.whiteboardOpen = !this.whiteboardOpen;
    var overlay = document.getElementById('whiteboardOverlay');
    if (overlay) overlay.style.display = this.whiteboardOpen ? 'flex' : 'none';
    var btn = document.getElementById('whiteboardBtn');
    if (btn) btn.classList.toggle('active', this.whiteboardOpen);

    if (this.whiteboardOpen && !this.whiteboardCanvas) {
      this.initWhiteboard();
    }

    if (this.isInstructor) {
      if (this.whiteboardOpen) {
        if (this.whiteboardCanvas) {
          this._scheduleWhiteboardSend();
        }
      } else {
        try {
          fetch(this.getApiUrl('/api/meeting'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
            body: JSON.stringify({ action: 'whiteboard', room_id: this.roomId, data: '' })
          });
        } catch (e) {}
        this._wbLastSent = '';
      }
    }
  }

  initWhiteboard() {
    var canvas = document.getElementById('whiteboardCanvas');
    if (!canvas) return;
    this.whiteboardCanvas = canvas;
    this.whiteboardCtx = canvas.getContext('2d');

    var self = this;
    this._resizeWhiteboardCanvas();

    this.whiteboardCtx.fillStyle = '#1e293b';
    this.whiteboardCtx.fillRect(0, 0, canvas.width, canvas.height);

    window.addEventListener('resize', function() {
      if (self.whiteboardOpen && self.whiteboardCanvas) {
        var imgData = self.whiteboardCtx.getImageData(0, 0, self.whiteboardCanvas.width, self.whiteboardCanvas.height);
        self._resizeWhiteboardCanvas();
        self.whiteboardCtx.putImageData(imgData, 0, 0);
      }
    });

    if (!this.isInstructor) {
      canvas.style.pointerEvents = 'none';
      return;
    }

    var getPos = function(e) {
      var rect = canvas.getBoundingClientRect();
      var clientX = e.touches ? e.touches[0].clientX : e.clientX;
      var clientY = e.touches ? e.touches[0].clientY : e.clientY;
      var scaleX = canvas.width / rect.width;
      var scaleY = canvas.height / rect.height;
      return { x: (clientX - rect.left) * scaleX, y: (clientY - rect.top) * scaleY };
    };

    var startDraw = function(e) {
      e.preventDefault();
      self.wbDrawing = true;
      var pos = getPos(e);
      self.whiteboardCtx.beginPath();
      self.whiteboardCtx.moveTo(pos.x, pos.y);
    };

    var draw = function(e) {
      if (!self.wbDrawing) return;
      e.preventDefault();
      var pos = getPos(e);
      self.whiteboardCtx.lineWidth = self.wbTool === 'eraser' ? 20 : self.wbSize;
      self.whiteboardCtx.strokeStyle = self.wbTool === 'eraser' ? '#1e293b' : self.wbColor;
      self.whiteboardCtx.lineCap = 'round';
      self.whiteboardCtx.lineJoin = 'round';
      self.whiteboardCtx.lineTo(pos.x, pos.y);
      self.whiteboardCtx.stroke();
    };

    var endDraw = function() {
      if (self.wbDrawing) {
        self.wbDrawing = false;
        self.whiteboardCtx.closePath();
        self._scheduleWhiteboardSend();
      }
    };

    canvas.addEventListener('mousedown', startDraw);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', endDraw);
    canvas.addEventListener('mouseleave', endDraw);
    canvas.addEventListener('touchstart', startDraw, { passive: false });
    canvas.addEventListener('touchmove', draw, { passive: false });
    canvas.addEventListener('touchend', endDraw);
  }

  _resizeWhiteboardCanvas() {
    var canvas = this.whiteboardCanvas;
    if (!canvas) return;
    var wrap = canvas.parentElement;
    if (!wrap) return;
    var w = wrap.clientWidth || 800;
    var h = wrap.clientHeight || 500;
    canvas.width = w;
    canvas.height = h;
    canvas.style.width = w + 'px';
    canvas.style.height = h + 'px';
  }

  clearWhiteboard() {
    if (!this.whiteboardCanvas || !this.isInstructor) return;
    this.whiteboardCtx.fillStyle = '#1e293b';
    this.whiteboardCtx.fillRect(0, 0, this.whiteboardCanvas.width, this.whiteboardCanvas.height);
    this._wbLastSent = '';
    try {
      fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({ action: 'whiteboard', room_id: this.roomId, data: '' })
      });
    } catch (e) {}
  }

  setWbColor(color) {
    this.wbColor = color;
    this.wbTool = 'pen';
    var btns = document.querySelectorAll('.wb-color-btn');
    btns.forEach(function(b) { b.classList.remove('active'); });
    var active = document.querySelector('.wb-color-btn[data-color="' + color + '"]');
    if (active) active.classList.add('active');
    var eraserBtn = document.getElementById('wbEraserBtn');
    if (eraserBtn) eraserBtn.classList.remove('active');
  }

  setWbEraser() {
    this.wbTool = 'eraser';
    var btns = document.querySelectorAll('.wb-color-btn');
    btns.forEach(function(b) { b.classList.remove('active'); });
    var eraserBtn = document.getElementById('wbEraserBtn');
    if (eraserBtn) eraserBtn.classList.add('active');
  }

  _scheduleWhiteboardSend() {
    if (this._wbSendTimeout) clearTimeout(this._wbSendTimeout);
    var self = this;
    this._wbSendTimeout = setTimeout(function() {
      self._sendWhiteboard();
    }, 500);
  }

  async _sendWhiteboard() {
    if (!this.whiteboardCanvas || !this.isInstructor) return;
    var dataUrl = this.whiteboardCanvas.toDataURL('image/jpeg', 0.5);
    if (dataUrl === this._wbLastSent) return;
    this._wbLastSent = dataUrl;
    try {
      var res = await fetch(this.getApiUrl('/api/meeting'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
        body: JSON.stringify({ action: 'whiteboard', room_id: this.roomId, data: dataUrl })
      });
      var result = await res.json();
      if (!result.success) {
        console.warn('Whiteboard send failed:', result.message);
      }
    } catch (e) {
      console.warn('Whiteboard send error:', e);
    }
  }

  _applyWhiteboard(dataUrl) {
    if (this.isInstructor) return;
    var overlay = document.getElementById('whiteboardOverlay');

    if (!dataUrl) {
      if (this.whiteboardOpen && overlay) {
        overlay.style.display = 'none';
        this.whiteboardOpen = false;
        var btn = document.getElementById('whiteboardBtn');
        if (btn) btn.classList.remove('active');
      }
      return;
    }

    if (!this.whiteboardOpen && overlay) {
      overlay.style.display = 'flex';
      this.whiteboardOpen = true;
      var btn = document.getElementById('whiteboardBtn');
      if (btn) btn.classList.add('active');
    }

    var canvas = document.getElementById('whiteboardCanvas');
    if (!canvas) return;
    if (!this.whiteboardCanvas) {
      this.whiteboardCanvas = canvas;
      this.whiteboardCtx = canvas.getContext('2d');
      this._resizeWhiteboardCanvas();
      canvas.style.pointerEvents = 'none';
    }
    var img = new Image();
    var ctx = this.whiteboardCtx;
    var w = canvas.width;
    var h = canvas.height;
    img.onload = function() {
      ctx.clearRect(0, 0, w, h);
      ctx.drawImage(img, 0, 0, w, h);
    };
    img.src = dataUrl;
  }
}
